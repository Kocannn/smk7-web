import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Download, FileSpreadsheet, Upload } from 'lucide-react';
import { FormEventHandler, useRef } from 'react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

type Exam = {
    id: number;
    title: string;
};

type Props = {
    exam: Exam;
};

export default function ImportQuestions({ exam }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        file: null as File | null,
    });
    const fileInputRef = useRef<HTMLInputElement>(null);

    const handleSubmit: FormEventHandler = (e) => {
        e.preventDefault();
        post(`/teacher/exams/${exam.id}/questions/import`, {
            forceFormData: true,
        });
    };

    const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0] ?? null;
        setData('file', file);
    };

    const downloadTemplate = () => {
        const header = 'soal,tipe,poin,opsi_a,opsi_b,opsi_c,opsi_d,opsi_e,jawaban,penjelasan\n';
        const example1 = '"Berapa hasil dari 2 + 3 ?",pilihan_ganda,5,"4","5","6","7",,b,"2 + 3 = 5"\n';
        const example2 = '"Jelaskan proses fotosintesis!",esai,10,,,,,,,,"Jawaban bebas"\n';
        const example3 = '"Ibukota Indonesia adalah ...",pilihan_ganda,3,"Jakarta","Bandung","Surabaya","Medan",,a,\n';
        const csv = header + example1 + example2 + example3;
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'template_import_soal.csv';
        a.click();
        URL.revokeObjectURL(url);
    };

    return (
        <>
            <Head title={`Import Soal — ${exam.title}`} />
            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                {/* Header */}
                <div>
                    <Button variant="ghost" size="sm" asChild className="mb-4">
                        <Link href={`/teacher/exams/${exam.id}/questions`}>
                            <ArrowLeft className="mr-2 h-4 w-4" />
                            Kembali
                        </Link>
                    </Button>
                    <h1 className="text-2xl font-semibold tracking-tight text-foreground">
                        Import Soal
                    </h1>
                    <p className="mt-2 text-muted-foreground">
                        Ujian: <span className="font-medium">{exam.title}</span>
                    </p>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    {/* Upload Form */}
                    <Card>
                        <CardHeader>
                            <CardTitle>Upload File</CardTitle>
                            <CardDescription>
                                Pilih file Excel (.xlsx) atau CSV (.csv) yang berisi soal
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={handleSubmit} className="space-y-4">
                                {/* File Input */}
                                <div
                                    className={`cursor-pointer rounded-lg border-2 border-dashed p-8 text-center transition-colors ${
                                        data.file
                                            ? 'border-emerald-300 bg-emerald-50 dark:border-emerald-700 dark:bg-emerald-900/20'
                                            : 'border-gray-300 hover:border-gray-400 dark:border-gray-700'
                                    }`}
                                    onClick={() => fileInputRef.current?.click()}
                                >
                                    <input
                                        ref={fileInputRef}
                                        type="file"
                                        accept=".xlsx,.csv"
                                        className="hidden"
                                        onChange={handleFileChange}
                                    />
                                    {data.file ? (
                                        <div className="flex flex-col items-center gap-2">
                                            <FileSpreadsheet className="h-10 w-10 text-emerald-500" />
                                            <p className="font-medium text-foreground">
                                                {data.file.name}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {(data.file.size / 1024).toFixed(1)} KB
                                            </p>
                                        </div>
                                    ) : (
                                        <div className="flex flex-col items-center gap-2">
                                            <Upload className="h-10 w-10 text-muted-foreground" />
                                            <p className="font-medium text-foreground">
                                                Klik untuk memilih file
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                .xlsx atau .csv, maksimal 5 MB
                                            </p>
                                        </div>
                                    )}
                                </div>

                                {errors.file && (
                                    <p className="text-sm text-red-500">{errors.file}</p>
                                )}

                                <Button
                                    type="submit"
                                    disabled={!data.file || processing}
                                    className="w-full"
                                >
                                    {processing ? 'Mengimport...' : 'Import Soal'}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    {/* Instructions */}
                    <div className="space-y-4">
                        <Card>
                            <CardHeader>
                                <CardTitle>Format File</CardTitle>
                                <CardDescription>
                                    File harus memiliki kolom berikut
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <div className="space-y-3 text-sm">
                                    <div className="grid grid-cols-[120px_1fr] gap-2">
                                        <span className="font-medium text-foreground">soal</span>
                                        <span className="text-muted-foreground">Wajib. Teks soal</span>
                                        <span className="font-medium text-foreground">tipe</span>
                                        <span className="text-muted-foreground">Wajib. <code>pilihan_ganda</code> atau <code>esai</code></span>
                                        <span className="font-medium text-foreground">poin</span>
                                        <span className="text-muted-foreground">Wajib. Angka 1–100</span>
                                        <span className="font-medium text-foreground">opsi_a..e</span>
                                        <span className="text-muted-foreground">Untuk PG. Minimal 2 opsi</span>
                                        <span className="font-medium text-foreground">jawaban</span>
                                        <span className="text-muted-foreground">Untuk PG. Huruf: a/b/c/d/e</span>
                                        <span className="font-medium text-foreground">penjelasan</span>
                                        <span className="text-muted-foreground">Opsional</span>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Contoh Format</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <pre className="overflow-x-auto rounded-lg bg-muted p-3 text-xs">
{`soal,tipe,poin,opsi_a,opsi_b,opsi_c,opsi_d,jawaban
"Berapa 2+3?",pilihan_ganda,5,"4","5","6","7",b
"Jelaskan fotosintesis!",esai,10,,,,
"Ibukota Indonesia?",pilihan_ganda,3,"Jakarta","Bandung","Surabaya","Medan",a`}
                                </pre>
                            </CardContent>
                        </Card>

                        <Button variant="outline" className="w-full" onClick={downloadTemplate}>
                            <Download className="mr-2 h-4 w-4" />
                            Download Template CSV
                        </Button>
                    </div>
                </div>
            </div>
        </>
    );
}
