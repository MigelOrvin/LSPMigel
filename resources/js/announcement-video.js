
/* ========================================
   DENTALCARE — ANNOUNCEMENT VIDEO
======================================== */

const videoInput = document.getElementById(
    "announcement-video"
);

if (videoInput) {

    const preview = document.getElementById(
        "announcement-video-preview"
    );

    const videoPlayer = document.getElementById(
        "announcement-preview-video"
    );

    const videoName = document.getElementById(
        "announcement-video-name"
    );

    const videoSize = document.getElementById(
        "announcement-video-size"
    );

    const videoError = document.getElementById(
        "announcement-video-error"
    );

    const removeButton = document.getElementById(
        "announcement-remove-video"
    );

    const removeInput = document.getElementById(
        "announcement-remove-video-input"
    );

    const existingVideo =
        videoInput.dataset.existingVideo || "";

    const maxFileSize = 20 * 1024 * 1024;

    let previewUrl = null;

    /* Format file size */

    function formatFileSize(bytes) {

        if (bytes < 1024 * 1024) {

            return `${(bytes / 1024).toFixed(1)} KB`;
        }

        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }

    /* Release temporary preview */

    function releasePreview() {

        videoPlayer.pause();

        videoPlayer.removeAttribute("src");

        videoPlayer.load();

        if (previewUrl) {

            URL.revokeObjectURL(previewUrl);

            previewUrl = null;
        }
    }

    /* Restore existing video */

    function restorePreview() {

        releasePreview();

        if (
            existingVideo &&
            removeInput.value !== "1"
        ) {

            videoPlayer.src = existingVideo;

            videoPlayer.load();

            videoName.textContent =
                "Video pengumuman saat ini";

            videoSize.textContent = "";

            preview.hidden = false;

        } else {

            preview.hidden = true;

            videoName.textContent = "";

            videoSize.textContent = "";
        }
    }

    /* Validation message */

    function showError(message) {

        videoInput.value = "";

        videoError.textContent = message;

        videoError.hidden = false;

        restorePreview();
    }

    /* Upload and preview */

    videoInput.addEventListener("change", () => {

        const file = videoInput.files[0];

        videoError.hidden = true;

        if (!file) {

            restorePreview();

            return;
        }

        const isMP4 = /\.mp4$/i.test(file.name)
            && (
                file.type === "video/mp4" ||
                file.type === ""
            );

        if (!isMP4) {

            showError(
                "Format video harus MP4."
            );

            return;
        }

        if (file.size > maxFileSize) {

            showError(
                "Ukuran video maksimal 20 MB."
            );

            return;
        }

        releasePreview();

        previewUrl = URL.createObjectURL(file);

        videoPlayer.src = previewUrl;

        videoPlayer.load();

        videoName.textContent = file.name;

        videoSize.textContent =
            formatFileSize(file.size);

        removeInput.value = "0";

        preview.hidden = false;
    });

    /* Playback error */

    videoPlayer.addEventListener("error", () => {

        if (!videoPlayer.getAttribute("src")) {
            return;
        }

        videoError.textContent =
            "Video tidak dapat diputar. Gunakan MP4 dengan codec H.264/AAC.";

        videoError.hidden = false;
    });

    /* Remove video */

    removeButton.addEventListener("click", () => {

        releasePreview();

        videoInput.value = "";

        removeInput.value = "1";

        videoName.textContent = "";

        videoSize.textContent = "";

        videoError.hidden = true;

        preview.hidden = true;
    });

    /* Cleanup when leaving page */

    window.addEventListener("pagehide", () => {

        if (previewUrl) {

            URL.revokeObjectURL(previewUrl);

            previewUrl = null;
        }
    });
}
