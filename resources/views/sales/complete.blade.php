@extends('layouts.master')

@section('title')
    Sale Completed
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Sale Completed</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="box">
            <div class="box-body">
                <div class="alert alert-success" style="margin-bottom: 0;">
                    <i class="fa fa-check-circle"></i>
                    Sale transaction completed and inventory updated.
                </div>
            </div>
            <div class="box-footer">
                @if (($setting->receipt_type ?? 1) == 1)
                    <button type="button" class="btn btn-default btn-flat" onclick="openReceipt('{{ route('pos.receipt') }}', 'Receipt')">
                        <i class="fa fa-print"></i> Print Receipt
                    </button>
                @else
                    <button type="button" class="btn btn-default btn-flat" onclick="openInvoice('{{ route('pos.invoice_pdf') }}', 'Invoice PDF')">
                        <i class="fa fa-file-pdf-o"></i> Print Invoice PDF
                    </button>
                @endif
                <a href="{{ route('pos.new') }}" class="btn btn-success btn-flat pull-right">
                    <i class="fa fa-cart-plus"></i> New Sale
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.cookie = "innerHeight=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";

    function openReceipt(url, title) {
        popupCenter(url, title, 625, 500);
    }

    function openInvoice(url, title) {
        popupCenter(url, title, 900, 675);
    }

    function popupCenter(url, title, w, h) {
        const dualScreenLeft = window.screenLeft !== undefined ? window.screenLeft : window.screenX;
        const dualScreenTop = window.screenTop !== undefined ? window.screenTop : window.screenY;
        const width = window.innerWidth || document.documentElement.clientWidth || screen.width;
        const height = window.innerHeight || document.documentElement.clientHeight || screen.height;
        const systemZoom = width / window.screen.availWidth;
        const left = (width - w) / 2 / systemZoom + dualScreenLeft;
        const top = (height - h) / 2 / systemZoom + dualScreenTop;

        const popup = window.open(url, title, `scrollbars=yes,width=${w / systemZoom},height=${h / systemZoom},top=${top},left=${left}`);
        if (! popup) {
            PosUI.notify('Popup was blocked by your browser. Please allow popups for this site to print.', 'danger');
            return;
        }
        if (window.focus) popup.focus();
    }
</script>
@endpush
