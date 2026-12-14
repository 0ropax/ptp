@section("full-navbar", true)


<div class="sidebar-container__content ptp-content">

    @if ($ptpJob->status === "failed")
        <div class="ptp-content-message">
            <div class="ptp-status ptp-status--failed">
                <span class="fa-stack fa-2x" title="Job failed">
                    <i class="fas fa-circle fa-stack-2x"></i>
                    <i class="fas fa-hat-wizard fa-stack-1x fa-inverse"></i>
                </span>
            </div>

            <p class="text-danger lead">
               The PTP conversion job has failed.
            </p>
        </div>
    @else
        <ptp-patch-grid
            v-if="jobStatus === 'waiting-for-review' || jobStatus === 'review-completed'"
            :images="filteredAnnotations"
            empty-url="{{ asset(config("thumbnails.empty_url")) }}"
            :selectable="!locked"
            v-on:select="handleSelect">
        </ptp-patch-grid>
    @endif


    <!--- Label Tree Sidebar tab --->
    @if($ptpJob->status === "waiting-for-review" || $ptpJob->status === "review-completed")
        <div v-if="selectedLabel && filteredAnnotations.length === 0"
             v-cloak
             class="text-info position-text-in-grid">
            There are no polygon proposals with the label <strong v-text="selectedLabel.name"></strong>.
        </div>
    @endif

</div>



<sidebar v-cloak open-tab="information">

    <!--- Information Table Sidebar tab --->
    <sidebar-tab
        name="information"
        icon="info-circle"
        title="Job information">

        <div class="sidebar-tab__content">
            <p>
                Job #{{  $ptpJob->id  }}

                @if ($ptpJob->status === "waiting-for-review" || $ptpJob->status === "review-completed")
                    <span class="label label-success">conversion finished</span>
                @elseif($ptpJob->status === "failed" )
                    <span class="label label-danger">conversion failed</span>
                @else
                    <span class="label label-default">not finished</span>
                @endif
            </p>

            <p>
                created
                <span title="{{$ptpJob->created_at->toIso8601String()}}">{{$ptpJob->created_at->diffForHumans()}}.</span>
            </p>

            <p>
                Status: {{  $ptpJob->status }}
            </p>


            <table class="table">
                <thead>
                    <tr>
                        <th colspan="2"> Job Information</th>
                    </tr>
                </thead>

                <tbody>

                <tr>
                    <td>
                        Ignore already converted points?
                    </td>

                    <td class="text-right">
                        @if( $ptpJob->conversion_options["already_converted_points"] === "ignored" )
                            <code>yes</code>
                        @else
                            <code>no</code>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td>
                        Polygons generated
                    </td>

                    <td class="text-right">
                        <code> {{  $ptpAnnotations->count() }} </code>
                    </td>
                </tr>

                @if ($ptpJob->status === "waiting-for-review" || $ptpJob->status === "failed")
                    @if ($ptpAnnotations->count() <= 0)
                        <tr>
                            <td colspan="2" class="text-muted">
                                No polygons could be generated for this job.
                            </td>
                        </tr>
                    @endif
                @endif
                </tbody>
            </table>

            <!--- Finish the PTP job Button --->
            <button
                type="button"
                class="btn btn-success btn-block"
                style="margin-bottom: 10px;"
                @click="finishReviewPtp"
                :disabled="locked" || annotations.length === 0
                @if($ptpJob->status === "review-completed")
                    title="This job has already been reviewed."
                @elseif($ptpJob->status === "pending" || $ptpJob->status === "in-progress")
                    title="Please wait for the conversion job to finish."
                @elseif($ptpJob->status === "failed")
                    title="This job cannot be reviewed because the conversion job failed."
                @endif
                >
                Finish review
            </button>


            <!--- Delete the PTP job Button --->
            @if ($ptpJob->status === "pending" || $ptpJob->status === "in-progress")
                <button class="btn btn-danger" type="button" title="The job cannot be deleted while the conversion is running" disabled> Delete this job </button>

            @elseif ($ptpJob->status === "review-completed")
                <button class="btn btn-danger" type="button" title="The job cannot be deleted after the review was finished" disabled> Delete this job </button>
            @else
                <div>
                    <button class="btn btn-danger"
                            @click="deletePtpJob"
                            :disabled="!userCanEditVolume"
                            type="button">Delete this job
                    </button>
                </div>
            @endif

            <!--- Permissions --->
            <p
                v-if="!userCanEditVolume"
                class="text-muted">
                You don't have the necessary permissions for this volume to delete this PTP job or review its proposals.
            </p>

        </div>

    </sidebar-tab>


    <!--- Label Tree Sidebar --->
    <sidebar-tab
        name="label"
        icon="tags"
        title="Label trees">

        <label-trees
            :trees="labelTrees"
            :show-favourites="true"
            @select="selectedLabel = $event"
            @deselect="selectedLabel = null"
            @clear="selectedLabel = null">
        </label-trees>
    </sidebar-tab>

</sidebar>



@push("styles")

<style>

    .ptp-content {
        height: 100%;
        position: relative;
    }

    .ptp-content-message {
        display: flex;
        flex-flow: column;
        justify-content: center;
        align-items: center;
        width: 100%;
        height: 100%;
        position: absolute;
        top: 0;
        left: 0;
        text-align: center;
    }

    .ptp-status {
        margin-bottom: 20px;
    }

    .ptp-status--failed {
        color: #d9524f;
    }

    .position-text-in-grid {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
    }

</style>

@endpush
