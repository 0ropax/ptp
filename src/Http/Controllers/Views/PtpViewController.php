<?php

namespace Biigle\Modules\Ptp\Http\Controllers\Views;


use Biigle\Http\Controllers\Views\Controller;
use Biigle\Volume;
use Biigle\Modules\Ptp\Support\PtpPointQuery;
use Biigle\Modules\Ptp\PtpJob as PtpJobModel;
use Illuminate\Http\Response;
use Illuminate\Http\Request;


/**
 * Controller for the main PTP job page.
 * Loads the volume and its jobs. Counts the point annotations of the volume.
 * Route: /volumes/{id}/ptp
 */
class PtpViewController extends Controller {

    /**
     *
     * Display the main PTP job page.
     *
     * @param Request $request
     * @param int $id
     */
    public function index(Request $request, int $id) {

        $volume = Volume::findOrFail($id);
        $user = $request->user();

        // Check the volume access, unless the user is a global admin
        if (!$user->can("sudo")) {
            $this->authorize("access", $volume);
        }

        if (!$volume->isImageVolume() || $volume->hasTiledImages()) {
            abort(Response::HTTP_NOT_FOUND);
        }


        $jobs = PtpJobModel::where("volume_id", $volume->id)
            ->orderByDesc("created_at")
            ->get();

        $newestJob = $jobs->first();


        // Count point annotations for each conversion choice
        $totalPointCount = PtpPointQuery::getPointsToConvert($volume, "included")->count();
        $remainingPointCount = PtpPointQuery::getPointsToConvert($volume, "ignored")->count();


        return view("ptp::index", compact(
            "volume",
            "totalPointCount",
            "jobs",
            "newestJob",
            "remainingPointCount",
        ));
    }
}
