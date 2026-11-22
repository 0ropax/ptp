<script>

import { ImageGridImage } from "./import.js";

export default {
    mixins: [
        ImageGridImage,
    ],

    computed: {
        selected() {
            return this.image.rejected;
        },
        overlayUrl() {
            // NOTE: The ImageGridImage comp expects a prop with the name "image".
            // Here, "this.image" refers to the PtpAnnotation Object
            // and "this.image.image" is the original Image which the Annotation belongs to.
            return `/ptp/patches/${this.image.image.uuid}/${this.image.id}/svg`;
        },

        locked() {
            return biigle.$require("ptp.jobStatus") === "review-completed";
        },
    },

    methods: {
        getThumbnailUrl() {
            return `/ptp/patches/${this.image.image.uuid}/${this.image.id}`;
        },
    },


}

</script>


<template>

    <figure
        class="image-grid__image image-grid__image--largo"
        :class="classObject">

        <div v-if="locked" class="ptp-lock-icon">
            <i class="fas fa-lock"></i>
        </div>

        <div v-if="selected" class="ptp-rejected-icon">
            <i class="fas fa-times"></i>
        </div>


        <img
            @click="toggleSelect"
            :src="srcUrl"
            @error="showEmptyImage">

        <img
            :src="overlayUrl"
            class="outlines">
    </figure>

</template>



<style scoped>

.ptp-lock-icon {
    pointer-events:none;
    position: absolute;
    width:100%;
    display:flex;
}

.ptp-rejected-icon {
    font-size: 6rem;
    pointer-events:none;
    position: absolute;
    height: 100%;
    display:flex;
    align-items: center;
}

</style>
