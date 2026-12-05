<?php

namespace Biigle\Tests\Modules\Ptp\Controller;

use ApiTestCase;
use Biigle\Image;
use Biigle\ImageAnnotation;
use Biigle\MediaType;
use Biigle\Modules\Ptp\PtpAnnotation;
use Biigle\Modules\Ptp\PtpJob;
use Biigle\Shape;
use Biigle\Volume;
use Biigle\Label;
use Illuminate\Testing\Fluent\AssertableJson;
use Log;
use Queue;

class PtpControllerTest extends ApiTestCase
{
    public function testCreateJob(): void
    {
        $image = Image::factory()->create(['volume_id' => $this->volume()->id]);

        //Test creating a Job with different types of users
        $imageAnnotation = ImageAnnotation::factory()->create([
            'image_id' => $image->id,
            'shape_id' => Shape::pointId(),
        ]);

        $url = '/api/v1/send-ptp-job/'.$this->volume()->id;
        $options = ["converted_points_sam" => "ignored"];

        $this->beGlobalGuest();
        $this->postJson($url, $options)->assertStatus(403);

        $this->beUser();
        $this->postJson($url, $options)->assertStatus(403);

        $this->beEditor();
        $this->postJson($url, $options)->assertStatus(200);
    }

    public function testSetPtpJobId(): void
    {
        //Test that when creating a Job a ptp_job_id is set
        $image = Image::factory()->create(['volume_id' => $this->volume()->id]);

        $imageAnnotation = ImageAnnotation::factory()->create([
            'image_id' => $image->id,
            'shape_id' => Shape::pointId(),
        ]);

        $url = '/api/v1/send-ptp-job/'.$this->volume()->id;

        $this->beEditor();
        $this->postJson($url, ["converted_points_sam" => "ignored"])->assertStatus(200);

        //$this->volume does not update with attrs
        $volume = Volume::where('id', $this->volume()->id)->first();

        $this->assertTrue(isset($volume->attrs['ptp_job_id']));

        $this->postJson($url, ["converted_points_sam" => "ignored"])->assertStatus(400)->assertJson(
            fn (AssertableJson $json) =>
            $json->where('message', 'Another point to polygon conversion job is running in this volume!')
                ->etc()
        );
    }

    public function testVideoVolumes()
    {
        $this->volume(['media_type_id' => MediaType::videoId()]);

        $this->beEditor();

        $url = '/api/v1/send-ptp-job/'.$this->volume()->id;

        $this->postJson($url)->assertStatus(400)->assertJson(
            fn (AssertableJson $json) =>
                $json->where('message', 'The point to polygon conversion cannot be executed on video volumes or volumes with very large images.')
                    ->etc()
        );
    }

    public function testTiledImages()
    {
        $image = Image::factory()->create([
            'volume_id' => $this->volume()->id,
            'tiled' => true,
        ]);

        $imageAnnotation = ImageAnnotation::factory()->create([
            'image_id' => $image->id,
            'shape_id' => Shape::pointId(),
        ]);

        $this->beEditor();

        $url = '/api/v1/send-ptp-job/'.$this->volume()->id;

        $this->postJson($url)->assertStatus(400)->assertJson(
            fn (AssertableJson $json) =>
                $json->where('message', 'The point to polygon conversion cannot be executed on video volumes or volumes with very large images.')
                    ->etc()
        );
    }


    // PTP main page is locked when volume hast tiled images
    public function testIndexViewControllerTiledImages()
    {
        $volume = $this->volume();

        Image::factory()->create([
            'volume_id' => $volume->id,
            'tiled' => true,
        ]);

        $this->beEditor();

        $this->get(route("volumes-ptp", $volume->id))->assertStatus(404);

    }

    // PTP main page is shown when volume doesn't contain any tiled images
    public function testIndexViewControllerPassingImages()
    {
        $volume = $this->volume();

        Image::factory()->create([
            'volume_id' => $volume->id,
            'tiled' => false,
        ]);

        $this->beEditor();

        $this->get(route("volumes-ptp", $volume->id))
            ->assertStatus(200)
            ->assertViewIs("ptp::index");
    }


    public function testReviewCanOnlyBeSavedOnce() {

        $volume = $this->volume();

        $image = Image::factory()->create(["volume_id" => $volume->id]);

        $sourceAnnotation = ImageAnnotation::factory()->create(["image_id" => $image->id, "shape_id" => Shape::pointId()]);

        $job = PtpJob::create(["volume_id" => $volume->id, "status" => "waiting-for-review", "conversion_options" => []]);

        $label = Label::factory()->create();

        $ptpAnnotation = PtpAnnotation::create([
            "ptp_job_id" => $job->id,
            "image_id" => $image->id,
            "label_id" => $label->id,
            "source_annotation_id" => $sourceAnnotation->id,
            "points" => [5, 10, 20, 30, 5, 10]]);

        $this->beEditor();

        // first save
        $this->postJson("/api/v1/ptp-jobs/{$job->id}/review", ["rejected" => [$ptpAnnotation->id]])->assertStatus(200);

        $this->assertSame("review-completed", $job->fresh()->status);

        // second save
        $this->postJson("/api/v1/ptp-jobs/{$job->id}/review", ["rejected" => [$ptpAnnotation->id]])->assertStatus(400);

    }


    public function testInvalidConversionOption(): void {
        $this->beEditor();

        $url = "/api/v1/send-ptp-job/".$this->volume()->id;

        $this->postJson($url, ["converted_points_sam" => "trash"])
            ->assertStatus(400)
            ->assertJson(["message" => "Invalid conversion option"]);
    }


    public function testNoImageAnnotations()
    {
        $this->beEditor();

        $url = '/api/v1/send-ptp-job/'.$this->volume()->id;

        $this->postJson($url,["converted_points_sam" => "ignored"])->assertStatus(400)->assertJson(
            fn (AssertableJson $json) =>
                $json->where('message', 'No point annotations to convert!')
                    ->etc()
        );
    }

    public function testBadJobGenerated()
    {
        //Test that if a bad job is generated a job ID is not present
        $image = Image::factory()->create(['volume_id' => $this->volume()->id]);

        $imageAnnotation = ImageAnnotation::factory()->create([
            'image_id' => $image->id,
            'shape_id' => Shape::pointId(),
        ]);

        $this->beEditor();

        Queue::shouldReceive('connection')
            ->andThrow(new \Exception('Mocked job failed!'));

        Log::shouldReceive('error')->once();

        $url = '/api/v1/send-ptp-job/'.$this->volume()->id;

        $this->postJson($url, ["converted_points_sam" => "ignored"])->assertStatus(500)->assertJson(
            fn (AssertableJson $json) =>
                $json->where('message', 'Mocked job failed!')
                    ->etc()
        );

        //$this->volume does not update with attrs
        $volume = Volume::where('id', $this->volume()->id)->first();

        $this->assertFalse(isset($volume->attrs['ptp_job_id']));
    }
}
