import Swal from 'sweetalert2';

/**
 * Show the session flash message (partials/flash.blade.php) as a SweetAlert2 popup:
 * success as a small toast at the top centre that closes by itself, errors as a dialog that waits for "OK".
 */
export function showFlash() {
    const source = document.getElementById('flash-messages');
    if (!source) {
        return;
    }

    const { success, error } = JSON.parse(source.textContent);

    if (error) {
        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            text: error,
            confirmButtonText: 'OK',
            confirmButtonColor: '#4f46e5',
        });
    } else if (success) {
        Swal.fire({
            toast: true,
            position: 'top',
            icon: 'success',
            title: success,
            showConfirmButton: false,
            showCloseButton: true,
            timer: 3500,
            timerProgressBar: true,
        });
    }
}
