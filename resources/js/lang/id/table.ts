import type table from '@/lang/en/table';

const id: typeof table = {
    show: 'Tampilkan',
    rows: 'baris',
    rowsPerPage: 'Jumlah baris',
    searchPlaceholder: 'Ketik untuk mencari lalu Enter',
    filterStatus: 'Saring berdasarkan status',
    search: 'Cari',
    number: 'No',
    actions: 'Aksi',
    empty: 'Belum ada data.',
    noMatch: 'Tidak ada data yang cocok dengan ":search".',
    summary: ':from - :to dari :total data',
    zero: '0 data',
    selectAll: 'Pilih semua di halaman ini',
    selectRow: 'Pilih baris :number',
    deleteSelected: 'Hapus yang terpilih',
    deleteSelectedCount: 'Hapus yang terpilih (:count)',
    delete: {
        title: 'Hapus :name?',
        question: 'Apakah Anda yakin ingin menghapus :name?',
        bulkTitle: 'Hapus data terpilih',
        bulkQuestion:
            'Apakah Anda yakin ingin menghapus :count :item terpilih?',
        cannotUndo: 'Tindakan ini tidak dapat dibatalkan.',
        confirm: 'Ya, hapus',
        confirmBulk: 'Hapus semua',
    },
    pagination: 'Navigasi halaman',
    first: 'Awal',
    previous: 'Sebelumnya',
    next: 'Berikutnya',
    last: 'Akhir',
};

export default id;
