<div class="report-signature">
    <table class="report-signature-parties" role="presentation">
        <tbody>
            <tr>
                <td>
                    <p>Dibuat Oleh,<br>Admin Sarana Prasarana</p>
                    <div class="report-signature-space"></div>
                    <p><strong>{{ Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin() ? Auth::user()->name : '_______________________' }}</strong></p>
                    <p>NIP. {{ Auth::user()?->isSuperAdmin() || Auth::user()?->isComplaintAdmin() ? (Auth::user()->nip ?: '____________________') : '____________________' }}</p>
                </td>
                <td>
                    <p>Sumedang, {{ $generatedAt->locale('id')->translatedFormat('j F Y') }}<br>Mengetahui,<br>Kepala Sekolah</p>
                    <div class="report-signature-space"></div>
                    <p><strong>Tatang Suryana, S.Ag., M.Pd.</strong></p>
                    <p>NIP. ____________________</p>
                </td>
            </tr>
        </tbody>
    </table>
</div>
