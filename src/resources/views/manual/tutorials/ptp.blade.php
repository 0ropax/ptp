@extends("manual.base")

@section("manual-title", "Magic SAM Point Conversion")

@section("manual-content")
    <div class="row">
        <p class="lead">
            <br>
            Convert point annotations of an image volume to polygon annotations using Magic SAM.
        </p>

        <p>
            Many image collections are annotated using only point annotations, which are sometimes not very useful.
            The Magic SAM point conversion tool allows you to convert existing point annotations of a whole image volume to polygons.
        </p>

        <div class="col-xs-6">
            <p class="text-center text-muted">
                <a href="{{ asset('vendor/ptp/images/manual/points.png') }}"><img src="{{ asset('vendor/ptp/images/manual/points.png') }}" width="100%"></a>
                before
            </p>
        </div>

        <div class="col-xs-6">
            <p class="text-center text-muted">
                <a href="{{ asset('vendor/ptp/images/manual/polygons.png') }}"><img src="{{ asset('vendor/ptp/images/manual/polygons.png') }}" width="100%"></a>
                after
            </p>
        </div>

        <p>
            Access the PTP tool through the tab with the <button class="btn btn-default btn-xs"><i class="fa fa-hat-wizard"></i></button> icon in the volume overview.
            This will redirect you to the main PTP configuration page.
        </p>

        <p>
            In the <strong>Scope of conversion</strong> section, you can choose whether to exclude points that already have an accepted permanent polygon annotation or
            to include all point annotations currently in this volume, including previously converted points.

            Click the <button class="btn btn-success btn-xs">Create job</button> button below to start the conversion.
        </p>

        <p>
            Depending on the number of images and annotations in the volume, the job may take a long time.
            For optimal results, there need to be numerous point annotations for each label of interest.
            Not all of the points may be converted, depending on the algorithm's ability to detect a valid boundary.
        </p>


        <br>
        <p class="lead">Job status and accessing the review page</p>
        <p>
            You will receive a notification once the conversion is finished. You can also view the status of the job in the job list at the top of the PTP configuration page.
            Jobs that are ready for review are highlighted:
        </p>

        <div class="list-group">
                <a class="list-group-item list-group-item-warning">
                    Job #1 created
                    <span> 1 min ago </span>
                    <span class="pull-right"> waiting-for-review</span>
                </a>
        </div>
        <p>
            Clicking on such an entry will open the review page.
        </p>

        <p>
            The review page displays the thumbnails of the polygon proposals that were successfully generated with SAM, based on the selected conversion option.
            <br>
            <br>
            You can use the <strong>Label Tree </strong> <i class="fa fa-tags"></i> tab in the sidebar to filter the proposals by label.
            Click a label to select it; click it again to clear the filter.
        </p>


        <br>
        <p class="lead">Review the proposals</p>
        <p>
            To reject a polygon proposal, click on its thumbnail. Clicking it again will undo the selection.
            After selecting all the polygon proposals you want to reject, you can finish the review by clicking the <button class="btn btn-success btn-xs">Finish review</button>
            button in the <strong>Job information</strong> tab in the sidebar.
            All accepted polygon proposals are saved as permanent polygon annotations in the volume. Rejected proposals are not saved as permanent annotations.
            <br>

            <strong>The review cannot be modified after confirmation.</strong>
            <br>
            <br>
            The original point annotations are retained and not deleted during the conversion or review process. To delete the point annotations you can browse
            them in <a href="{{ route('manual-tutorials', ['largo', 'largo']) }}">Largo</a> and filter the annotations by shape.
        </p>


        <br>
        <p class="lead">Deleting a conversion job</p>
        <p>
            You can delete a conversion job if it has failed or is waiting-for-review,
            by clicking the <button class="btn btn-danger btn-xs">Delete this job</button> button in the sidebar of the review page.
            Jobs that are still running or have been reviewed cannot be deleted.
        </p>
    </div>
@endsection
