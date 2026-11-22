<script>

import { ImageGrid } from "./import.js";
import Image from "./ptpPatchGridImage.vue";

/**
 * A variant of the image grid used to display the PTP proposal thumbnails with their SVG overlays.
 *
 * @type {Object}
 */
export default {
    mixins: [ImageGrid],
    components: {
        imageGridImage: Image,
    },


};

</script>

