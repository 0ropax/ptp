<?php

namespace Biigle\Modules\Ptp\Http\Controllers\Api;

use Biigle\Http\Controllers\Api\Controller;
use Biigle\ImageAnnotation;
use Biigle\ImageAnnotationLabel;
use Biigle\Modules\Ptp\PtpJob;
use Biigle\Modules\Ptp\PtpAnnotation;
use Biigle\Project;
use Biigle\Role;
use Biigle\Shape;
use Biigle\LabelTree;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;


/**
 * Handles the PTP job reviews and job deletion.
 */
class PtpReviewController extends Controller {

    /**
     * Display the PTP review page with the annotations and label tree.
     *
     * @param Request $request
     * @param int $id
     */
    public function showReviewPage(Request $request, int $id) {

        $ptpJob = PtpJob::findOrFail($id);
        $volume = $ptpJob->volume;
        $user = $request->user();

        if (!$request->user()->can("sudo")) {
            $this->authorize("access", $volume);
        }

        if (!$volume->isImageVolume() || $volume->hasTiledImages()) {
            abort(Response::HTTP_NOT_FOUND);
        }

        // Only show label trees the user is allowed to see
        if ($user->can('sudo')) {
            // Global admins have no restrictions.
            $projectIds = $volume->projects()->pluck('id');
        } else {
            // Collection of all project IDs that the user and the volume have in common
            // and where the user is editor, expert, guest or admin.
            $projectIds = Project::inCommon($user, $volume->id, [
                Role::editorId(),
                Role::expertId(),
                Role::adminId(),
                Role::guestId(),
            ])->pluck('id');
        }

        $labelTrees = LabelTree::select('id', 'name', 'version_id')
            ->with('labels', 'version')
            ->whereIn('id', function ($query) use ($projectIds) {
                $query->select('label_tree_id')
                    ->from('label_tree_project')
                    ->whereIn('project_id', $projectIds);
            })
            ->get();


        $ptpAnnotations = PtpAnnotation::where("ptp_job_id", $id)
            ->with(["image", "label"])
            ->get();


        return view('ptp::review', compact(
            "ptpJob",
            "volume",
            "ptpAnnotations",
            "labelTrees"));
    }



    /**
     * Manages the patch for the PTP annotations, both image and SVG overlay.
     *
     * @param Request $request
     * @param string $uuid
     * @param int $id
     * @param string|null $type
     */
    public function showPatch(Request $request, string $uuid, int $id, ?string $type = null) {

        $ptpAnnotation = PtpAnnotation::findOrFail($id);
        $image = $ptpAnnotation->image;
        $volume = $image->volume;

        if (!$request->user()->can("sudo")) {
            $this->authorize("access", $volume);
        }
        if ($image->uuid !== $uuid) {
            abort(404);
        }
        if ($type === "svg") {
            $format = "svg";
        } else {
            $format = config("largo.patch_format");
        }

        $prefix = fragment_uuid_path($uuid);
        $path = "{$prefix}/{$id}.{$format}";

        return Storage::disk(config('ptp.patch_storage_disk'))->response($path);
    }


    /**
     * Saves accepted polygon proposals to permanent ImageAnnotations.
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     * @throws \Throwable
     */
    public function review(Request $request, int $id) {

        $ptpJob = PtpJob::findOrFail($id);
        $volume = $ptpJob->volume;

        if (!$request->user()->can("sudo")) {
            $this->authorize("edit-in", $volume);
        }

        // Checks if the rejected annotation IDs are in the right format.
        $rejIds = $request->input("rejected");

        if (!is_array($rejIds)) {
            abort(400, "Rejected IDs should be an array.");
        }

        foreach ($rejIds as $rejId) {
            if (!is_int($rejId)) {
                abort(400, "Rejected IDs should be integers.");
            }
        }


        $result = DB::transaction(function () use ($id, $rejIds, $request) {
            $accepted = 0;

            // Prevents multiple users from saving same review (after it was already saved by one)
            $job = PtpJob::where("id", $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($job->status !== "waiting-for-review") {
                abort(400);
            }

            // All proposals that are not in the rejected array are automatically accepted
            $acceptedAnnotations = PtpAnnotation::where("ptp_job_id", $id)
                ->whereNotIn("id", $rejIds)
                ->with("label")
                ->get();

            $polygonShapeId = Shape::polygon()->id;

            // Saves accepted polygon proposals as permanent ImageAnnotations
            foreach ($acceptedAnnotations as $ptpAnnotation) {
                // If the label of an annotation has been deleted before it was saved permanently, skip this annotation
                if ($ptpAnnotation->label === null) {
                    continue;
                }

                $imageAnnotation = new ImageAnnotation();
                $imageAnnotation->points = $ptpAnnotation->points;
                $imageAnnotation->image_id = $ptpAnnotation->image_id;
                $imageAnnotation->shape_id = $polygonShapeId;
                $imageAnnotation->save();

                $ptpAnnotation->annotation_id = $imageAnnotation->id;
                $ptpAnnotation->save();

                $imageAnnotationLabel = new ImageAnnotationLabel();
                $imageAnnotationLabel->annotation_id = $imageAnnotation->id;
                $imageAnnotationLabel->label_id = $ptpAnnotation->label_id;
                $imageAnnotationLabel->user_id = $request->user()->id;
                $imageAnnotationLabel->confidence = 1.0;
                $imageAnnotationLabel->save();

                $accepted++;
            }

            $job->status = "review-completed";
            $job->save();

            return [
                "accepted" => $accepted
            ];

        });

        return response()->json($result);
    }


    /**
     * Deletes a PTP job and cleans up its patch files.
     * A job can only be deleted when its review hasn't been saved or when the job has failed.
     *
     * @param Request $request
     * @param int $id
     * @throws \Throwable
     */
    public function destroy(Request $request, int $id) {

        $ptpJob = PtpJob::findOrFail($id);
        $volume = $ptpJob->volume;


        if (!$request->user()->can("sudo")) {
            $this->authorize("edit-in", $volume);
        }


        $ptpAnnotations = DB::transaction(function () use ($id) {

            $ptpJob = PtpJob::where("id", $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($ptpJob->status === "waiting-for-review" || $ptpJob->status === "failed") {

                // Load the PtpAnnotations to maintain enough information so the patches can be deleted later
                $ptpAnnotations = $ptpJob->annotations()
                    ->with("image")
                    ->get();

                $ptpJob->delete();

                return $ptpAnnotations;

            } else {
                abort(403, "The job cannot be deleted in this state.");
            }

        });

        $format = config("largo.patch_format");
        $disk = Storage::disk(config("ptp.patch_storage_disk"));

        foreach ($ptpAnnotations as $ptpAnnotation) {

            $prefix = fragment_uuid_path($ptpAnnotation->image->uuid);
            $path = "{$prefix}/{$ptpAnnotation->id}.{$format}";
            $svgPath = "{$prefix}/{$ptpAnnotation->id}.svg";

            $disk->delete([$path, $svgPath]);
        }

        return response("PTP job was deleted successfully", 200);

    }

}
