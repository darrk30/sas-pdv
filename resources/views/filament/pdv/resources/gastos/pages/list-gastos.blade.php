<x-filament-panels::page>

{{ $this->table }}

{{-- ══ IFRAME IMPRESIÓN EN PÁGINA ══ --}}
<div x-data="gastosTicketPrint()"
     @pdv-imprimir-ticket-gasto.window="cargar($event.detail.url)">
    <iframe id="gastos-ticket-frame"
        style="position:fixed;left:-9999px;top:-9999px;width:1px;height:1px;border:0;opacity:0;"
        @load="onLoad()"></iframe>
</div>

<script>
function gastosTicketPrint() {
    return {
        pendingPrint: false,
        cargar(url) {
            this.pendingPrint = true;
            const iframe = document.getElementById('gastos-ticket-frame');
            iframe.src = url;
        },
        onLoad() {
            if (!this.pendingPrint) return;
            this.pendingPrint = false;
            const iframe = document.getElementById('gastos-ticket-frame');
            if (iframe && iframe.contentWindow) {
                iframe.contentWindow.print();
            }
        }
    };
}
</script>

</x-filament-panels::page>
