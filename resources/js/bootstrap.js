import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Marbot-Friendly Human-Readable Error Interceptor
window.axios.interceptors.response.use(
    (response) => response,
    (error) => {
        // Ignore aborted / cancelled requests (e.g. fast navigation or explicit cancel)
        if (axios.isCancel(error) || error?.code === 'ERR_CANCELED') {
            return Promise.reject(error);
        }

        let humanMessage = "Terjadi kesalahan yang tidak diketahui.";

        if (!error.response) {
            // Check whether client is truly offline or server is unreachable
            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                humanMessage = "Koneksi internet terputus. Pastikan internet Anda aktif dan coba lagi.";
            } else {
                humanMessage = "Tidak dapat terhubung ke server. Silakan muat ulang halaman atau coba beberapa saat lagi.";
            }
        } else {
            const status = error.response.status;
            if (status >= 500) {
                humanMessage = "Maaf, sistem/server sedang sibuk. Mohon tunggu sebentar dan coba lagi.";
            } else if (status === 419) {
                humanMessage = "Sesi halaman telah berakhir atau kedaluwarsa. Silakan muat ulang (refresh) halaman.";
            } else if (status === 403) {
                humanMessage = "Anda tidak memiliki akses untuk melakukan tindakan ini.";
            } else if (status === 422) {
                humanMessage = "Beberapa data yang Anda masukkan belum tepat. Silakan periksa kolom yang berwarna merah.";
            } else if (status === 404) {
                humanMessage = "Data yang Anda cari tidak dapat ditemukan di sistem.";
            } else {
                humanMessage = error.response.data?.message || humanMessage;
            }
        }

        error.humanMessage = humanMessage;

        // Globally alert network errors if they are not 422 (which are usually handled inline)
        if (!error.response || (error.response.status !== 422 && error.response.status !== 404)) {
            // Avoid duplicate banners
            const existingAlert = document.getElementById('global-network-alert');
            if (existingAlert) {
                existingAlert.remove();
            }

            // Show floating alert
            const div = document.createElement('div');
            div.id = 'global-network-alert';
            div.className = 'fixed top-4 left-1/2 -translate-x-1/2 z-[100] bg-rose-600 text-white px-5 py-3 rounded-full shadow-lg text-sm font-semibold whitespace-nowrap animate-bounce';
            div.innerText = humanMessage;
            document.body.appendChild(div);
            setTimeout(() => {
                if (div.parentNode) div.remove();
            }, 4000);
        }

        return Promise.reject(error);
    }
);
