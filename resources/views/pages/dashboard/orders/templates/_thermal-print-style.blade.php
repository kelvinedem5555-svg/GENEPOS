<style>
    /**
     * Thermal receipt paper (80mm): a fixed A4 page height would
     * feed a long blank strip after every receipt.
     */
    @media print {
        @page {
            size: 80mm auto;
            margin: 2mm;
        }

        html, body {
            width: 80mm !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }

        .thermal-print-content {
            width: 80mm !important;
            max-width: 80mm !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
        }
    }
</style>
