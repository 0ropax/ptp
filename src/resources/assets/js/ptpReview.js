import { Sidebar, SidebarTab, LabelTrees } from "./import.js";

import PtpPatchGrid from "./ptpPatchGrid.vue";
import PtpJob from "./api/ptpJob.js";

/**
 * Handles everything surrounding the PTP Review-Page
 */
export default {
    components: {
        sidebar: Sidebar,
        sidebarTab: SidebarTab,
        ptpPatchGrid: PtpPatchGrid,
        labelTrees: LabelTrees,
    },


    data() {
        return {
            jobId: biigle.$require("ptp.jobId"),
            volumeId: biigle.$require("ptp.volumeId"),
            annotations: biigle.$require("ptp.annotations"),
            jobStatus: biigle.$require("ptp.jobStatus"),
            labelTrees: biigle.$require("ptp.labelTrees"),
            selectedLabel: null,
            unsavedChangesFlag: false,
            userCanEditVolume: biigle.$require("ptp.userCanEditVolume"),
        };
    },

    created() {
        // Show which proposals have been saved or dismissed
        if (this.jobStatus === "review-completed") {
            this.annotations.forEach(annotation => {
                annotation.rejected = annotation.annotation_id === null;
            });
        }
    },


    methods: {
        handleSelect(annotation) {
            if (this.locked) {
                return;
            }

            this.unsavedChangesFlag = true;
            annotation.rejected = !annotation.rejected;
        },

        finishReviewPtp() {
            const rejectedIds = [];

            for (const annotation of this.annotations) {
                if (annotation.rejected === true) {
                    rejectedIds.push(annotation.id);
                }
            }

            if (confirm("Are you sure you want to finish the review? Your selection will be saved and cannot be changed afterwards." +
                "\n\nPress OK to continue saving.")) {

                PtpJob.review({ id: this.jobId }, { rejected: rejectedIds })
                    .then(() => {
                        this.unsavedChangesFlag = false;
                        window.location.reload();
                    })
                    .catch(() => {
                        alert("The PTP job could not be saved successfully. An error occurred or it was deleted in the mean time. Please return to the PTP main page.");
                    });
            }
        },

        deletePtpJob() {
            if (confirm("Are you sure you want to delete this job?\n\nPress OK to delete the job and its polygon proposals. " +
                "The source annotations will not be removed.")) {

                PtpJob.destroy( { id:this.jobId })
                    .then((response) => {
                        this.unsavedChangesFlag = false;

                        sessionStorage.setItem("ptpJobDeleted", response.body);

                        window.location.href = `/volumes/${this.volumeId}/ptp`;

                    })
                    .catch(() => {
                      alert("The PTP job could not be deleted successfully.");
                });
            }
        },

        messageBeforePageExit(event) {
            if (this.jobStatus === "waiting-for-review" && this.unsavedChangesFlag === true) {
                event.preventDefault();
                event.returnValue = "";
            }
        },
    },


    computed: {
        locked() {
            return !this.userCanEditVolume || this.jobStatus !== "waiting-for-review";
        },

        filteredAnnotations() {
            if (!this.selectedLabel) {
                return this.annotations;
            }

            const filtered = [];

            for (const annotation of this.annotations) {
                if (annotation.label_id === this.selectedLabel.id) {
                    filtered.push(annotation);
                }
            }

            return filtered;
        }
    },


    mounted() {
        window.addEventListener("beforeunload", this.messageBeforePageExit);
    },

    beforeUnmount() {
        window.removeEventListener("beforeunload", this.messageBeforePageExit);
    },

};
