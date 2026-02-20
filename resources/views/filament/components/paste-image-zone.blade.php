<div
    x-data="{
        loading: false,
        handlePaste(e) {
            const item = e.clipboardData?.items?.[0];
            if (!item || !item.type.startsWith('image/')) return;
            e.preventDefault();
            const file = item.getAsFile();
            if (!file) return;
            this.uploadFile(file);
        },
        handleDrop(e) {
            e.preventDefault();
            e.stopPropagation();
            const files = e.dataTransfer?.files;
            if (!files?.length) return;
            for (const file of files) {
                if (!file.type.startsWith('image/')) continue;
                this.uploadFile(file);
            }
        },
        uploadFile(file) {
            this.loading = true;
            const reader = new FileReader();
            reader.onload = () => {
                const base64 = reader.result;
                $wire.savePastedImage(base64).then(() => { this.loading = false; }).catch(() => { this.loading = false; });
            };
            reader.onerror = () => { this.loading = false; };
            reader.readAsDataURL(file);
        },
        dragover(e) { e.preventDefault(); e.currentTarget.classList.add('ring-2', 'ring-primary-500'); },
        dragleave(e) { e.currentTarget.classList.remove('ring-2', 'ring-primary-500'); }
    }"
    x-on:paste="handlePaste($event)"
    x-on:drop="handleDrop($event)"
    x-on:dragover="dragover($event)"
    x-on:dragleave="dragleave($event)"
    tabindex="0"
    role="button"
    class="rounded-xl border-2 border-dashed border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800/50 p-6 text-center transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary-500"
>
    <p class="text-sm text-gray-600 dark:text-gray-400">
        <span x-show="!loading">اضغط هنا ثم الصق (Ctrl+V) أو اسحب الصورة وأفلتها — تُحفظ محلياً فقط</span>
        <span x-show="loading" x-cloak>جاري الحفظ...</span>
    </p>
</div>
