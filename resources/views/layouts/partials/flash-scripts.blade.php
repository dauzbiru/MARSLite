{{-- Notifikasi flash session memakai SweetAlert2 (sama seperti MARS utama). --}}
<script>
    @if (session('success'))
    try { Swal.fire({ toast: true, position: 'top', icon: 'success', title: @json(session('success')), showConfirmButton: false, timer: 3000, timerProgressBar: true }); } catch (e) {}
    @endif
    @if (session('warning') && ! session('incomplete') && ! session('unfilled'))
    try { Swal.fire({ icon: 'warning', text: @json(session('warning')), confirmButtonText: 'OK', confirmButtonColor: '#2563EB', customClass: { popup: 'swal-small', confirmButton: 'swal-small-btn' }, didOpen: function () { var c = Swal.getHtmlContainer(); if (c) c.style.whiteSpace = 'pre-line'; } }); } catch (e) {}
    @endif
    @if (session('error'))
    try { Swal.fire({ icon: 'error', text: @json(session('error')), confirmButtonText: 'OK', confirmButtonColor: '#2563EB', customClass: { popup: 'swal-small', confirmButton: 'swal-small-btn' } }); } catch (e) {}
    @endif
</script>
