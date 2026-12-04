from __future__ import annotations

import html
import math
import xml.etree.ElementTree as ET
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont
from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.lib.units import inch
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import (
    PageBreak,
    Paragraph,
    SimpleDocTemplate,
    Spacer,
    Table,
    TableStyle,
)


OUT = Path(__file__).resolve().parent
FONT_REGULAR_PATH = Path(r"C:\Windows\Fonts\arial.ttf")
FONT_BOLD_PATH = Path(r"C:\Windows\Fonts\arialbd.ttf")


def font(size: int, bold: bool = False) -> ImageFont.FreeTypeFont:
    path = FONT_BOLD_PATH if bold else FONT_REGULAR_PATH
    return ImageFont.truetype(str(path), size) if path.exists() else ImageFont.load_default()


def text_lines(draw: ImageDraw.ImageDraw, text: str, selected_font: ImageFont.FreeTypeFont, width: int) -> list[str]:
    result: list[str] = []
    for paragraph in text.split("\n"):
        if not paragraph:
            result.append("")
            continue
        words = paragraph.split()
        line = ""
        for word in words:
            candidate = f"{line} {word}".strip()
            if line and draw.textlength(candidate, font=selected_font) > width:
                result.append(line)
                line = word
            else:
                line = candidate
        if line:
            result.append(line)
    return result


def entity(identifier: str, title: str, x: int, y: int, fields: list[str]) -> dict:
    height = 48 + len(fields) * 25 + 18
    return {"id": identifier, "title": title, "x": x, "y": y, "w": 510, "h": height, "fields": fields}


ERD_W, ERD_H = 3100, 2050
COLS = [50, 660, 1270, 1880, 2490]
ROWS = [115, 425, 735, 1045, 1355, 1665]
ERD_NODES = [
    entity("categories", "kategoris", COLS[0], ROWS[0], ["PK id", "nama"]),
    entity("users", "users", COLS[2], ROWS[0], ["PK id", "name, email, role, status", "profil + preferensi notifikasi"]),
    entity("availability", "technician_availabilities", COLS[4], ROWS[0], ["PK id", "FK technician_id -> users", "weekday, jam, daily_capacity"]),
    entity("notifications", "notifikasis", COLS[3], ROWS[0], ["PK id", "FK user_id -> users", "FK complaint_id -> pengaduans", "judul, pesan, dibaca_pada"]),
    entity("facilities", "saranas", COLS[0], ROWS[1], ["PK id", "FK kategori_id -> kategoris", "nama, kode, lokasi, kondisi", "status aktif/nonaktif"]),
    entity("complaints", "pengaduans", COLS[2], ROWS[1], ["PK id, nomor (unik)", "FK user_id -> users (pelapor)", "FK kategori_id, sarana_id", "FK handled_by, technician_id -> users", "FK duplicate_of -> pengaduans", "status, prioritas, sla_deadline"]),
    entity("attachments", "pengaduan_attachments", COLS[4], ROWS[1], ["PK id", "FK pengaduan_id -> pengaduans", "FK uploaded_by -> users", "path, mime_type, size"]),
    entity("api_tokens", "api_access_tokens", COLS[0], ROWS[2], ["PK id", "FK user_id -> users", "token_hash, expires_at"]),
    entity("faqs", "faqs", COLS[1], ROWS[2], ["PK id", "question, answer, is_published"]),
    entity("work_orders", "perintah_kerjas", COLS[2], ROWS[2], ["PK id", "FK pengaduan_id -> pengaduans (unik)", "FK teknisi_id, ditugaskan_oleh -> users", "status_kerja, tgl_penanganan"]),
    entity("updates", "tanggapans", COLS[3], ROWS[2], ["PK id", "FK pengaduan_id -> pengaduans", "FK user_id -> users", "status, isi"]),
    entity("ratings", "ratings", COLS[4], ROWS[2], ["PK id", "FK pengaduan_id -> pengaduans (unik)", "FK user_id -> users", "stars, feedback"]),
    entity("maintenance_plans", "facility_maintenance_plans", COLS[0], ROWS[3], ["PK id", "FK facility_id -> saranas (unik)", "FK assigned_technician_id, created_by -> users", "interval_days, next_due_at, is_active"]),
    entity("activities", "aktivitass", COLS[1], ROWS[3], ["PK id", "FK user_id -> users", "aktivitas, referensi"]),
    entity("cost_requests", "pengajuan_biayas", COLS[2], ROWS[3], ["PK id", "FK perintah_kerja_id, pengaduan_id", "FK vendor_id -> vendors", "FK diajukan/diverifikasi/disetujui/dicairkan_oleh -> users", "estimasi_biaya, status_pengajuan"]),
    entity("notification_deliveries", "notification_deliveries", COLS[3], ROWS[3], ["PK id", "FK notification_id -> notifikasis", "channel, status, delivered_at"]),
    entity("spare_parts", "spare_parts", COLS[4], ROWS[3], ["PK id", "code, name, stock, minimum_stock"]),
    entity("maintenance_logs", "facility_maintenance_logs", COLS[0], ROWS[4], ["PK id", "FK maintenance_plan_id -> facility_maintenance_plans", "FK performed_by -> users", "condition_after, performed_at"]),
    entity("annual_budgets", "annual_budgets", COLS[1], ROWS[4], ["PK id", "FK updated_by -> users", "year (unik), amount"]),
    entity("checklists", "work_order_checklists", COLS[2], ROWS[4], ["PK id", "FK perintah_kerja_id -> perintah_kerjas", "item, sort_order, completed_at"]),
    entity("procurement_records", "procurement_records", COLS[3], ROWS[4], ["PK id", "FK vendor_id, work_order_id", "FK repair_cost_request_id, recorded_by", "reference, amount, purchased_at"]),
    entity("spare_movements", "spare_part_movements", COLS[4], ROWS[4], ["PK id", "FK spare_part_id -> spare_parts", "FK user_id, work_order_id", "type, quantity, note"]),
    entity("work_order_parts", "work_order_spare_parts", COLS[2], ROWS[5], ["PK id", "FK work_order_id -> perintah_kerjas", "FK spare_part_id -> spare_parts", "quantity; pasangan FK unik"]),
    entity("vendors", "vendors", COLS[3], ROWS[5], ["PK id", "name, contact_name, phone, email", "address, is_active"]),
]

ERD_EDGES = [
    ("categories", "facilities", "1:N"),
    ("categories", "complaints", "1:N"),
    ("facilities", "complaints", "1:N"),
    ("users", "complaints", "pelapor / petugas / teknisi"),
    ("complaints", "attachments", "1:N"),
    ("users", "attachments", "pengunggah"),
    ("complaints", "updates", "1:N"),
    ("users", "updates", "penulis"),
    ("complaints", "ratings", "0:1"),
    ("users", "ratings", "pemberi nilai"),
    ("complaints", "work_orders", "0:1"),
    ("users", "work_orders", "teknisi / penugas"),
    ("work_orders", "checklists", "1:N"),
    ("work_orders", "work_order_parts", "1:N"),
    ("spare_parts", "work_order_parts", "1:N"),
    ("spare_parts", "spare_movements", "1:N"),
    ("users", "spare_movements", "pelaku"),
    ("work_orders", "spare_movements", "pemakaian"),
    ("work_orders", "cost_requests", "1:N"),
    ("complaints", "cost_requests", "1:N"),
    ("users", "cost_requests", "pengaju / pemeriksa / penyetuju / pencair"),
    ("vendors", "cost_requests", "1:N"),
    ("vendors", "procurement_records", "1:N"),
    ("work_orders", "procurement_records", "0:N"),
    ("cost_requests", "procurement_records", "0:N"),
    ("users", "procurement_records", "pencatat"),
    ("facilities", "maintenance_plans", "0:1"),
    ("users", "maintenance_plans", "teknisi / pembuat"),
    ("maintenance_plans", "maintenance_logs", "1:N"),
    ("users", "maintenance_logs", "pelaksana"),
    ("users", "notifications", "1:N"),
    ("complaints", "notifications", "0:N"),
    ("notifications", "notification_deliveries", "1:N"),
    ("users", "availability", "1:N"),
    ("users", "activities", "1:N"),
    ("users", "annual_budgets", "pengubah"),
    ("users", "api_tokens", "1:N"),
]


FLOW_W, FLOW_H = 2600, 3890
FLOW_NODES = [
    {"id": "role-student", "title": "SISWA (user)", "text": "Melapor, melacak, mengonfirmasi, membuka kembali, memberi rating.", "x": 50, "y": 150, "w": 560, "h": 175, "shape": "note"},
    {"id": "role-teacher", "title": "GURU (guru)", "text": "Membuat laporan; mengelola data siswa dan sarana sesuai izin.", "x": 670, "y": 150, "w": 560, "h": 175, "shape": "note"},
    {"id": "role-admin", "title": "SUPER ADMIN (admin / super_admin)", "text": "Mengelola sistem dan alur kerja sesuai hak akses.", "x": 1290, "y": 150, "w": 560, "h": 175, "shape": "note"},
    {"id": "role-complaint-admin", "title": "ADMIN PENGADUAN (admin_pengaduan)", "text": "Memeriksa laporan, menetapkan prioritas/SLA, menugaskan teknisi.", "x": 1910, "y": 150, "w": 640, "h": 175, "shape": "note"},
    {"id": "role-technician", "title": "TEKNISI (teknisi)", "text": "Mengerjakan tugas, mengisi checklist, mencatat sparepart dan bukti.", "x": 50, "y": 350, "w": 560, "h": 175, "shape": "note"},
    {"id": "role-treasurer", "title": "BENDAHARA (bendahara)", "text": "Memverifikasi biaya dan mencatat pencairan/pengadaan.", "x": 670, "y": 350, "w": 560, "h": 175, "shape": "note"},
    {"id": "role-school-leader", "title": "KEPALA SEKOLAH (kasek)", "text": "Menyetujui pengajuan biaya perbaikan.", "x": 1290, "y": 350, "w": 560, "h": 175, "shape": "note"},
    {"id": "role-vice-leader", "title": "WAKASEK SARPRAS (wakasek)", "text": "Memantau dashboard, anggaran, sarana, dan laporan sesuai izin.", "x": 1910, "y": 350, "w": 640, "h": 175, "shape": "note"},
    {"id": "start", "title": "MULAI", "text": "", "x": 1000, "y": 620, "w": 600, "h": 85, "shape": "terminator"},
    {"id": "access", "title": "Masuk ke SIPRAS", "text": "Semua role masuk sesuai akun dan hak akses.\nSiswa pakai NIS, guru NIP, petugas email.\nOpsional: pindai QR sarana aktif untuk info publik;\nlogin lalu formulir otomatis memilih sarana.", "x": 1000, "y": 745, "w": 600, "h": 150},
    {"id": "form", "title": "SISWA / GURU: buat pengaduan", "text": "Pilih kategori/lokasi; isi uraian dan prioritas; unggah foto.", "x": 1000, "y": 930, "w": 600, "h": 120},
    {"id": "valid", "title": "Data valid?", "text": "", "x": 1140, "y": 1095, "w": 320, "h": 140, "shape": "diamond"},
    {"id": "fix", "title": "Perbaiki formulir", "text": "Ikuti pesan validasi, lalu kirim ulang.", "x": 100, "y": 1110, "w": 530, "h": 110},
    {"id": "saved", "title": "Laporan tersimpan", "text": "Tiket dibuat; status awal menunggu.\nFoto dan lampiran dicatat bersama laporan.", "x": 1000, "y": 1275, "w": 600, "h": 120},
    {"id": "review", "title": "ADMIN PENGADUAN / SUPER ADMIN: tinjau", "text": "Periksa isi laporan; tentukan prioritas dan batas SLA.", "x": 1000, "y": 1410, "w": 600, "h": 120},
    {"id": "accepted", "title": "Laporan diterima?", "text": "", "x": 1140, "y": 1575, "w": 320, "h": 140, "shape": "diamond"},
    {"id": "rejected", "title": "SELESAI — DITOLAK", "text": "Alasan dicatat; pelapor mendapat kabar.", "x": 100, "y": 1590, "w": 530, "h": 110, "shape": "terminator"},
    {"id": "assign", "title": "Admin menugaskan teknisi", "text": "Pastikan teknisi aktif dan kapasitas tersedia.\nBuat perintah kerja serta checklist.", "x": 1000, "y": 1760, "w": 600, "h": 125},
    {"id": "technician", "title": "TEKNISI: kerjakan perintah kerja", "text": "Ubah status menjadi diproses; catat tindakan dan checklist.", "x": 1000, "y": 1925, "w": 600, "h": 120},
    {"id": "inventory", "title": "JIKA memakai sparepart", "text": "Catat pemakaian; stok berkurang dan riwayat tersimpan.", "x": 1730, "y": 1930, "w": 650, "h": 115, "shape": "note"},
    {"id": "budget", "title": "Perlu biaya tambahan?", "text": "", "x": 1140, "y": 2090, "w": 320, "h": 140, "shape": "diamond"},
    {"id": "request", "title": "TEKNISI / ADMIN: ajukan biaya", "text": "Catat estimasi dan rincian kebutuhan.", "x": 1730, "y": 2080, "w": 650, "h": 105},
    {"id": "verify-cost", "title": "BENDAHARA: verifikasi pengajuan", "text": "Periksa rincian biaya.", "x": 1730, "y": 2220, "w": 650, "h": 105},
    {"id": "approve-cost", "title": "KEPALA SEKOLAH: setujui biaya", "text": "Setujui pengajuan yang sudah diverifikasi.", "x": 1730, "y": 2360, "w": 650, "h": 105},
    {"id": "pay", "title": "BENDAHARA: cairkan biaya", "text": "Catat pencairan dan unggah foto nota.", "x": 1730, "y": 2500, "w": 650, "h": 105},
    {"id": "finish", "title": "TEKNISI: unggah bukti selesai", "text": "Lampirkan foto sesudah perbaikan; status menjadi selesai.", "x": 1000, "y": 2690, "w": 600, "h": 120},
    {"id": "satisfied", "title": "Pelapor puas?", "text": "", "x": 1140, "y": 2855, "w": 320, "h": 140, "shape": "diamond"},
    {"id": "reopen", "title": "BELUM: buka kembali", "text": "Sampaikan alasan; batas bawaan 30 hari.\nStatus kembali diproses.", "x": 100, "y": 2870, "w": 530, "h": 120},
    {"id": "confirm", "title": "SUDAH: konfirmasi & beri rating", "text": "Pelapor mengonfirmasi lalu memberi nilai 1–5.", "x": 1730, "y": 2870, "w": 650, "h": 110},
    {"id": "end", "title": "SELESAI", "text": "Riwayat tersedia sesuai hak akses.", "x": 1000, "y": 3080, "w": 600, "h": 90, "shape": "terminator"},
    {"id": "maintenance", "title": "SARANA & PEMELIHARAAN", "text": "Admin membuat jadwal → pengingat harian → teknisi mencatat pemeriksaan → sistem menyimpan kondisi dan jadwal berikutnya.", "x": 50, "y": 3280, "w": 600, "h": 190, "shape": "note"},
    {"id": "finance", "title": "ANGGARAN & PENGADAAN", "text": "Bendahara mengelola pagu/transaksi; Wakasek memantau; Kasek menyetujui pengajuan biaya.", "x": 690, "y": 3280, "w": 600, "h": 190, "shape": "note"},
    {"id": "reports", "title": "LAPORAN & RIWAYAT", "text": "Sarana, pekerjaan, anggaran, dan pengadaan; cetak atau ekspor PDF/Excel.", "x": 1330, "y": 3280, "w": 600, "h": 190, "shape": "note"},
    {"id": "notify", "title": "NOTIFIKASI & SLA", "text": "In-app, email, WhatsApp melalui worker; pemeriksaan SLA tiap 15 menit.", "x": 1970, "y": 3280, "w": 580, "h": 190, "shape": "note"},
    {"id": "api", "title": "AKSES MOBILE", "text": "Semua peran yang diizinkan memakai API /api/v1 dengan Bearer token.", "x": 370, "y": 3500, "w": 600, "h": 145, "shape": "note"},
    {"id": "wakasek", "title": "WAKASEK: PEMANTAUAN", "text": "Dashboard dan laporan sarana/anggaran sesuai hak akses role.", "x": 1030, "y": 3500, "w": 600, "h": 145, "shape": "note"},
    {"id": "admin-support", "title": "ADMIN: DATA PENDUKUNG", "text": "Master sarana, kategori, teknisi, stok sparepart dan jadwal.", "x": 1690, "y": 3500, "w": 600, "h": 145, "shape": "note"},
]

FLOW_EDGES = [
    ("start", "access", ""),
    ("access", "form", ""),
    ("form", "valid", ""),
    ("valid", "saved", "YA"),
    ("valid", "fix", "TIDAK"),
    ("fix", "form", "ULANG"),
    ("saved", "review", ""),
    ("review", "accepted", ""),
    ("accepted", "assign", "YA"),
    ("accepted", "rejected", "TIDAK"),
    ("assign", "technician", ""),
    ("technician", "budget", ""),
    ("technician", "inventory", "opsional"),
    ("budget", "finish", "TIDAK"),
    ("budget", "request", "YA"),
    ("request", "verify-cost", ""),
    ("verify-cost", "approve-cost", ""),
    ("approve-cost", "pay", ""),
    ("pay", "finish", ""),
    ("finish", "satisfied", ""),
    ("satisfied", "confirm", "YA"),
    ("satisfied", "reopen", "TIDAK"),
    ("reopen", "technician", "ULANGI"),
    ("confirm", "end", ""),
]
FLOW_ROUTES = {
    ("fix", "form"): [
        (365, 1165),
        (365, 990),
        (1000, 990),
    ],
    ("pay", "finish"): [
        (2055, 2605),
        (2055, 2750),
        (1600, 2750),
    ],
    ("reopen", "technician"): [
        (630, 2930),
        (800, 2930),
        (800, 1985),
        (1000, 1985),
    ],
    ("confirm", "end"): [
        (2055, 2980),
        (2055, 3125),
        (1600, 3125),
    ],
}
FLOW_LABEL_POINTS = {
    ("reopen", "technician"): (740, 2895),
}


def draw_arrow(draw: ImageDraw.ImageDraw, start: tuple[float, float], end: tuple[float, float], width: int = 3) -> None:
    draw.line([start, end], fill="black", width=width)
    angle = math.atan2(end[1] - start[1], end[0] - start[0])
    size = 14
    points = [
        end,
        (end[0] - size * math.cos(angle - 0.48), end[1] - size * math.sin(angle - 0.48)),
        (end[0] - size * math.cos(angle + 0.48), end[1] - size * math.sin(angle + 0.48)),
    ]
    draw.polygon(points, fill="black")


def center(node: dict) -> tuple[float, float]:
    return node["x"] + node["w"] / 2, node["y"] + node["h"] / 2


def edge_points(first: dict, second: dict) -> tuple[tuple[float, float], tuple[float, float]]:
    ax, ay = center(first)
    bx, by = center(second)
    dx, dy = bx - ax, by - ay
    if dx == 0 and dy == 0:
        return (ax, ay), (bx, by)
    af = min((first["w"] / 2) / abs(dx) if dx else math.inf, (first["h"] / 2) / abs(dy) if dy else math.inf)
    bf = min((second["w"] / 2) / abs(dx) if dx else math.inf, (second["h"] / 2) / abs(dy) if dy else math.inf)
    return (ax + dx * af, ay + dy * af), (bx - dx * bf, by - dy * bf)


def draw_erd_png(path: Path) -> None:
    scale = 1
    image = Image.new("RGB", (ERD_W * scale, ERD_H * scale), "white")
    draw = ImageDraw.Draw(image)
    regular, bold = font(17), font(22, True)
    title_font = font(34, True)
    draw.text((50, 25), "ERD SIPRAS — ENTITAS DAN RELASI UTAMA", fill="black", font=title_font)
    draw.text((50, 72), "FK ditampilkan di tiap tabel; QR sarana adalah tautan berbasis kode, bukan tabel tersendiri. Infrastruktur Laravel tidak ditampilkan.", fill="black", font=regular)
    nodes = {item["id"]: item for item in ERD_NODES}
    for source, target, _label in ERD_EDGES:
        a, b = edge_points(nodes[source], nodes[target])
        draw.line([a, b], fill="black", width=2)
    for node in ERD_NODES:
        x, y, w, h = node["x"], node["y"], node["w"], node["h"]
        draw.rectangle((x, y, x + w, y + h), fill="white", outline="black", width=3)
        draw.line((x, y + 42, x + w, y + 42), fill="black", width=2)
        draw.text((x + 12, y + 8), node["title"], fill="black", font=bold)
        for index, value in enumerate(node["fields"]):
            draw.text((x + 14, y + 51 + index * 25), value, fill="black", font=regular)
    draw.text((50, ERD_H - 36), "Catatan: sebagian FK users merujuk peran berbeda. Kardinalitas sesuai constraint dan relasi aplikasi yang diterapkan.", fill="black", font=regular)
    image.save(path, dpi=(150, 150))


def draw_flow_node(draw: ImageDraw.ImageDraw, node: dict) -> None:
    x, y, w, h = node["x"], node["y"], node["w"], node["h"]
    shape = node.get("shape", "box")
    if shape == "diamond":
        draw.polygon([(x + w / 2, y), (x + w, y + h / 2), (x + w / 2, y + h), (x, y + h / 2)], fill="white", outline="black")
        draw.line([(x + w / 2, y), (x + w, y + h / 2), (x + w / 2, y + h), (x, y + h / 2), (x + w / 2, y)], fill="black", width=3)
    elif shape == "terminator":
        draw.ellipse((x, y, x + w, y + h), fill="white", outline="black", width=3)
    elif shape == "note":
        draw.rectangle((x, y, x + w, y + h), fill="white", outline="black", width=3)
    else:
        draw.rounded_rectangle((x, y, x + w, y + h), radius=18, fill="white", outline="black", width=3)

    heading_font = font(21, True)
    body_font = font(17)
    if shape == "diamond":
        lines = text_lines(draw, node["title"], heading_font, w - 80)
        line_height = 26
        start_y = y + h / 2 - len(lines) * line_height / 2
        for index, line in enumerate(lines):
            draw.text((x + w / 2, start_y + index * line_height), line, fill="black", font=heading_font, anchor="mm")
        return
    heading_lines = text_lines(draw, node["title"], heading_font, w - 36)
    body_lines = text_lines(draw, node["text"], body_font, w - 36)
    total_height = len(heading_lines) * 27 + len(body_lines) * 23
    start_y = y + max(12, (h - total_height) / 2)
    for index, line in enumerate(heading_lines):
        draw.text((x + w / 2, start_y + index * 27), line, fill="black", font=heading_font, anchor="mm")
    body_start = start_y + len(heading_lines) * 27 + 4
    for index, line in enumerate(body_lines):
        draw.text((x + w / 2, body_start + index * 23), line, fill="black", font=body_font, anchor="mm")


def draw_flow_png(path: Path) -> None:
    image = Image.new("RGB", (FLOW_W, FLOW_H), "white")
    draw = ImageDraw.Draw(image)
    title_font = font(36, True)
    draw.text((60, 24), "FLOWCHART SIPRAS — PERAN DAN ALUR SISTEM", fill="black", font=title_font)
    draw.text((60, 66), "Semua role • alur dibuat berurutan dan bercabang hanya untuk keputusan penting.", fill="black", font=font(19))
    nodes = {item["id"]: item for item in FLOW_NODES}
    for source, target, label in FLOW_EDGES:
        route = FLOW_ROUTES.get((source, target))
        if route:
            draw.line(route, fill="black", width=3)
            draw_arrow(draw, route[-2], route[-1])
            mid = route[1]
        else:
            a, b = edge_points(nodes[source], nodes[target])
            draw_arrow(draw, a, b)
            mid = ((a[0] + b[0]) / 2, (a[1] + b[1]) / 2)
        if label:
            mid = FLOW_LABEL_POINTS.get((source, target), mid)
            label_font = font(16, True)
            box = draw.textbbox(mid, label, font=label_font, anchor="mm")
            draw.rectangle((box[0] - 4, box[1] - 2, box[2] + 4, box[3] + 2), fill="white")
            draw.text(mid, label, fill="black", font=label_font, anchor="mm")
    for node in FLOW_NODES:
        draw_flow_node(draw, node)
    image.save(path, dpi=(150, 150))


def make_drawio(path: Path, title: str, width: int, height: int, nodes: list[dict], edges: list[tuple]) -> None:
    mxfile = ET.Element("mxfile", {"host": "app.diagrams.net", "modified": "2026-11-30T00:25:33.000Z", "agent": "Copilot", "version": "24.7.17", "type": "device"})
    diagram = ET.SubElement(mxfile, "diagram", {"id": title.lower().replace(" ", "-"), "name": title})
    model = ET.SubElement(diagram, "mxGraphModel", {"dx": str(width), "dy": str(height), "grid": "1", "gridSize": "10", "guides": "1", "tooltips": "1", "connect": "1", "arrows": "1", "fold": "1", "page": "1", "pageScale": "1", "pageWidth": str(width), "pageHeight": str(height), "math": "0", "shadow": "0"})
    root = ET.SubElement(model, "root")
    ET.SubElement(root, "mxCell", {"id": "0"})
    ET.SubElement(root, "mxCell", {"id": "1", "parent": "0"})
    node_map = {node["id"]: node for node in nodes}
    for node in nodes:
        if "fields" in node:
            value = "<b>" + html.escape(node["title"]) + "</b><br>" + "<br>".join(html.escape(field) for field in node["fields"])
            style = "swimlane;html=1;rounded=0;whiteSpace=wrap;startSize=42;fillColor=#FFFFFF;strokeColor=#000000;fontColor=#000000;fontSize=14;align=left;verticalAlign=top;spacingLeft=10;spacingTop=7;"
        else:
            value = "<b>" + html.escape(node["title"]) + "</b>"
            if node["text"]:
                value += "<br>" + "<br>".join(html.escape(line) for line in node["text"].split("\n"))
            shape = node.get("shape", "box")
            shape_style = {"diamond": "rhombus", "terminator": "ellipse", "note": "note", "box": "rounded=1;arcSize=12"}.get(shape, "rounded=1;arcSize=12")
            style = f"{shape_style};html=1;whiteSpace=wrap;fillColor=#FFFFFF;strokeColor=#000000;fontColor=#000000;fontSize=15;align=center;verticalAlign=middle;"
        cell = ET.SubElement(root, "mxCell", {"id": node["id"], "value": value, "style": style, "vertex": "1", "parent": "1"})
        ET.SubElement(cell, "mxGeometry", {"x": str(node["x"]), "y": str(node["y"]), "width": str(node["w"]), "height": str(node["h"]), "as": "geometry"})
    for index, edge in enumerate(edges):
        source, target = edge[0], edge[1]
        label = edge[2] if len(edge) > 2 else ""
        style = "edgeStyle=orthogonalEdgeStyle;orthogonalLoop=1;rounded=0;html=1;jettySize=auto;strokeColor=#000000;fontColor=#000000;fontSize=13;"
        if "fields" in node_map[source]:
            style += "startArrow=ERone;startFill=0;endArrow=ERmany;endFill=0;"
        else:
            style += "endArrow=block;endFill=1;"
        cell = ET.SubElement(root, "mxCell", {"id": f"edge-{index}", "value": html.escape(label), "style": style, "edge": "1", "parent": "1", "source": source, "target": target})
        ET.SubElement(cell, "mxGeometry", {"relative": "1", "as": "geometry"})
    ET.indent(mxfile, space="  ")
    ET.ElementTree(mxfile).write(path, encoding="utf-8", xml_declaration=True)


def pdf_from_image(image_path: Path, pdf_path: Path, pixel_size: tuple[int, int]) -> None:
    from reportlab.pdfgen import canvas as pdf_canvas

    page_width = pixel_size[0] / 150 * inch
    page_height = pixel_size[1] / 150 * inch
    pdf = pdf_canvas.Canvas(str(pdf_path), pagesize=(page_width, page_height), pageCompression=1)
    pdf.drawImage(str(image_path), 0, 0, width=page_width, height=page_height, preserveAspectRatio=False, mask="auto")
    pdf.showPage()
    pdf.save()


def build_erd() -> None:
    png = OUT / "erd-sipras.png"
    pdf = OUT / "erd-sipras.pdf"
    draw_erd_png(png)
    pdf_from_image(png, pdf, (ERD_W, ERD_H))
    make_drawio(OUT / "erd-sipras.drawio", "ERD SIPRAS", ERD_W, ERD_H, ERD_NODES, ERD_EDGES)


def build_flowchart() -> None:
    png = OUT / "flowchart-sipras.png"
    pdf = OUT / "flowchart-sipras.pdf"
    draw_flow_png(png)
    pdf_from_image(png, pdf, (FLOW_W, FLOW_H))
    make_drawio(OUT / "flowchart-sipras.drawio", "Flowchart SIPRAS", FLOW_W, FLOW_H, FLOW_NODES, FLOW_EDGES)


def handbook_styles():
    if FONT_REGULAR_PATH.exists() and FONT_BOLD_PATH.exists():
        pdfmetrics.registerFont(TTFont("SIPRAS", str(FONT_REGULAR_PATH)))
        pdfmetrics.registerFont(TTFont("SIPRAS-Bold", str(FONT_BOLD_PATH)))
        regular_font, bold_font = "SIPRAS", "SIPRAS-Bold"
    else:
        regular_font, bold_font = "Helvetica", "Helvetica-Bold"
    base = getSampleStyleSheet()
    return {
        "title": ParagraphStyle("GuideTitle", parent=base["Title"], fontName=bold_font, fontSize=26, leading=31, alignment=TA_CENTER, textColor=colors.black, spaceAfter=12),
        "subtitle": ParagraphStyle("GuideSubtitle", parent=base["Normal"], fontName=regular_font, fontSize=12, leading=17, alignment=TA_CENTER, textColor=colors.black, spaceAfter=8),
        "h1": ParagraphStyle("GuideH1", parent=base["Heading1"], fontName=bold_font, fontSize=17, leading=22, textColor=colors.black, spaceBefore=8, spaceAfter=8),
        "h2": ParagraphStyle("GuideH2", parent=base["Heading2"], fontName=bold_font, fontSize=12, leading=16, textColor=colors.black, spaceBefore=7, spaceAfter=4),
        "body": ParagraphStyle("GuideBody", parent=base["BodyText"], fontName=regular_font, fontSize=9.5, leading=14, spaceAfter=6),
        "small": ParagraphStyle("GuideSmall", parent=base["BodyText"], fontName=regular_font, fontSize=8, leading=11),
        "bullet": ParagraphStyle("GuideBullet", parent=base["BodyText"], fontName=regular_font, fontSize=9.3, leading=13, leftIndent=13, firstLineIndent=-9, spaceAfter=3),
        "script": ParagraphStyle("GuideScript", parent=base["BodyText"], fontName=regular_font, fontSize=10.4, leading=16, leftIndent=13, rightIndent=13, spaceBefore=5, spaceAfter=8),
    }


def guide_footer(canvas, doc) -> None:
    canvas.saveState()
    canvas.setStrokeColor(colors.black)
    canvas.setLineWidth(0.5)
    canvas.line(42, 34, A4[0] - 42, 34)
    canvas.setFont("Helvetica", 8)
    canvas.drawString(42, 22, "Panduan SIPRAS • berdasarkan kode dan skema proyek")
    canvas.drawRightString(A4[0] - 42, 22, f"Halaman {doc.page}")
    canvas.restoreState()


def add_p(canvas_story: list, text: str, style: ParagraphStyle) -> None:
    canvas_story.append(Paragraph(text, style))


def add_bullets(canvas_story: list, entries: list[str], style: ParagraphStyle) -> None:
    for item in entries:
        canvas_story.append(Paragraph(f"• {item}", style))


def add_table(canvas_story: list, rows: list[list[str]], widths: list[float], style: ParagraphStyle) -> None:
    wrapped = [[Paragraph(value, style) for value in row] for row in rows]
    table = Table(wrapped, colWidths=widths, repeatRows=1, hAlign="LEFT")
    table.setStyle(TableStyle([
        ("GRID", (0, 0), (-1, -1), 0.55, colors.black),
        ("BACKGROUND", (0, 0), (-1, 0), colors.whitesmoke),
        ("TEXTCOLOR", (0, 0), (-1, -1), colors.black),
        ("FONTNAME", (0, 0), (-1, 0), "Helvetica-Bold"),
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("LEFTPADDING", (0, 0), (-1, -1), 6),
        ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ("TOPPADDING", (0, 0), (-1, -1), 5),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
    ]))
    canvas_story.extend([table, Spacer(1, 8)])


def build_guide() -> None:
    styles = handbook_styles()
    story: list = [
        Spacer(1, 75),
        Paragraph("PANDUAN SISTEM SIPRAS", styles["title"]),
        Paragraph("Sistem Informasi Pengaduan dan Pemeliharaan Sarana Prasarana", styles["subtitle"]),
        Paragraph("SMK Informatika Sumedang • Panduan langkah demi langkah alur sistem, kode, database, dan presentasi", styles["subtitle"]),
        Spacer(1, 32),
        Paragraph("Bahan belajar dan presentasi penguji", styles["h2"]),
        Paragraph("Dokumen ini menjelaskan implementasi SIPRAS yang ada di repositori saat disusun. Ikuti langkah berurutan untuk memahami alur pengaduan; gunakan diagram ERD dan flowchart terpisah untuk melihat gambaran visual.", styles["body"]),
        Paragraph("Versi acuan: Laravel 13, PHP 8.3, MySQL • 30 November 2026", styles["small"]),
        PageBreak(),
    ]

    add_p(story, "1. SIPRAS itu apa?", styles["h1"])
    add_p(story, "SIPRAS adalah aplikasi web dan API untuk mencatat pengaduan sarana prasarana sekolah, memverifikasi dan menugaskan teknisi, memantau perbaikan, merawat aset secara berkala, mengendalikan sparepart dan biaya, serta menyajikan laporan.", styles["body"])
    add_p(story, "Tujuan praktisnya: laporan tidak tercecer, setiap tiket punya status dan penanggung jawab, bukti dan riwayat tersimpan, serta pelapor dapat mengetahui hasilnya.", styles["body"])
    add_p(story, "Teknologi yang tampak pada proyek: Laravel 13 dan PHP 8.3; MySQL untuk operasional dan SQLite in-memory untuk test; tampilan Blade/Bootstrap; API JSON `/api/v1`; PDF/Excel/cetak untuk laporan.", styles["body"])

    add_p(story, "2. Siapa memakai SIPRAS?", styles["h1"])
    add_table(story, [
        ["Peran", "Fokus pekerjaan"],
        ["Siswa (`user`) dan guru", "Membuat laporan, melacak tiket, menerima hasil, membuka kembali bila belum tuntas sesuai batas, memberi rating setelah konfirmasi."],
        ["Admin Pengaduan dan Super Admin", "Meninjau laporan, mengatur prioritas/SLA, menugaskan teknisi, mengelola sarana, jadwal pemeliharaan dan data sesuai kewenangan."],
        ["Teknisi", "Menerima work order, mengisi checklist/tindakan, menggunakan sparepart, mengajukan biaya jika perlu, mengunggah foto hasil."],
        ["Bendahara", "Memeriksa pengajuan biaya dan mencatat pencairan beserta foto nota."],
        ["Kepala sekolah (`kasek`)", "Menyetujui biaya yang sudah diverifikasi bendahara."],
        ["Wakasek Sarpras (`wakasek`)", "Peran pengelolaan/pemantauan sarpras dan laporan yang diizinkan."],
    ], [135, 365], styles["small"])
    add_p(story, "Nama role disimpan pada kolom `users.role`; middleware dan pemeriksaan controller membatasi aksi. Jangan menjelaskan bahwa semua menu dapat dipakai semua peran.", styles["body"])

    add_p(story, "3. Langkah demi langkah: dari masuk sampai pengaduan tuntas", styles["h1"])
    add_p(story, "Ikuti urutan ini saat mencoba sistem atau menjelaskan flowchart kepada penguji. Cabang biaya dan pembukaan kembali hanya dilakukan bila diperlukan.", styles["body"])
    add_table(story, [
        ["Langkah", "Siapa dan apa yang dilakukan", "Hasil yang terlihat"],
        ["1. Kenali sarana (opsional)", "Pindai QR pada label sarana. Halaman publik menampilkan data sarana yang masih aktif. Pengelola yang berwenang dapat membuat QR dari halaman sarana.", "Setelah masuk, tombol lapor membuka formulir dengan sarana tersebut sudah dipilih. Sarana nonaktif tidak bisa dibuka dari QR."],
        ["2. Masuk", "Siswa memakai NIS, guru memakai NIP, petugas memakai email, lalu memasukkan kata sandi. Akun harus aktif; ikuti permintaan ganti kata sandi sementara jika muncul.", "SIPRAS membuka dashboard sesuai role. Menu dan aksi dibatasi berdasarkan hak akses."],
        ["3. Buat pengaduan", "Siswa/guru memilih kategori, mengisi judul, lokasi, uraian dan prioritas, lalu mengunggah foto bukti. Sarana, lampiran tambahan, dan koordinat dapat diisi bila relevan.", "Sistem memvalidasi data dan file. Jika ada kemungkinan laporan duplikat, periksa saran sistem sebelum mengirim ulang."],
        ["4. Catat dan lacak tiket", "Setelah formulir berhasil dikirim, simpan nomor tiket. Pelapor dapat melihat perkembangan melalui akun; pelacakan publik meminta nomor tiket dan kecocokan identitas.", "Data pengaduan tersimpan dengan status awal `menunggu`; foto dan metadata lampiran tersimpan. Nomor tiket dibuat oleh sistem."],
        ["5. Tinjau laporan", "Admin Pengaduan atau Super Admin memeriksa bukti dan isi. Admin dapat menolak dengan catatan, atau menerima sambil menetapkan prioritas, SLA, dan teknisi aktif yang tersedia.", "Jika ditolak, status `ditolak` dan alur berhenti. Jika diterima, status menjadi `diverifikasi`, riwayat diperbarui, dan teknisi diberi tugas."],
        ["6. Kerjakan tugas", "Sistem membuat work order dan checklist. Teknisi mengerjakan pemeriksaan, persiapan, perbaikan, uji fungsi, kebersihan, dan dokumentasi; teknisi mencatat progres serta tindakan.", "Status pekerjaan dapat dipantau. Penggunaan sparepart mengurangi stok dan mencatat pemakaian serta mutasinya."],
        ["7. Ajukan biaya (jika perlu)", "Teknisi atau admin mengajukan estimasi dan rincian. Bendahara memverifikasi, Kepala Sekolah menyetujui, lalu Bendahara mencairkan dengan mengunggah foto nota.", "Urutan status biaya: `menunggu → diverifikasi → disetujui → dicairkan`. Setelah pencairan, status work order dan pengaduan kembali ke `diproses` agar teknisi melanjutkan."],
        ["8. Laporkan selesai", "Teknisi mengisi checklist sesuai pekerjaan dan memperbarui hasil tindakan. Saat menandai selesai, teknisi wajib menyertakan foto sesudah perbaikan.", "Pengaduan berstatus `selesai`; foto bukti dan riwayat tindakan dapat ditinjau oleh pihak berwenang."],
        ["9. Konfirmasi atau buka kembali", "Pelapor memeriksa hasil. Jika sudah sesuai, pelapor mengonfirmasi dan kemudian dapat memberi rating 1–5. Jika belum tuntas, pelapor dapat mengirim alasan untuk membuka kembali selama masih dalam jendela konfigurasi.", "Rating hanya dapat diberikan setelah konfirmasi. Pembukaan kembali mengubah status ke `diproses`, mengaktifkan lagi work order, dan memperbarui SLA. Nilai bawaan jendela ini 30 hari."],
        ["10. Pantau dan evaluasi", "Admin dan pimpinan melihat dashboard, riwayat, laporan, anggaran, sarana, serta pekerjaan sesuai hak akses masing-masing.", "Catatan pengaduan, perubahan status, pekerjaan, pemakaian barang, biaya, notifikasi, dan aktivitas dapat ditelusuri."],
    ], [76, 222, 202], styles["small"])
    add_p(story, "<b>Alur hafalan:</b> Pindai QR (opsional) → masuk → lapor → admin memeriksa → teknisi mengerjakan → biaya bila perlu → unggah bukti selesai → pelapor mengonfirmasi dan menilai.", styles["body"])

    add_p(story, "4. Arti status dan aturan penting", styles["h1"])
    add_table(story, [
        ["Status pengaduan", "Penjelasan singkat"],
        ["`menunggu`", "Laporan baru, menanti pemeriksaan admin."],
        ["`diverifikasi`", "Laporan diterima; teknisi dan SLA ditetapkan."],
        ["`diproses`", "Teknisi sedang bekerja atau melanjutkan pekerjaan."],
        ["`butuh_biaya`", "Status internal work order saat pekerjaan menunggu proses biaya; bukan status pengaduan umum."],
        ["`selesai`", "Teknisi melaporkan pekerjaan selesai dan mengunggah bukti sesudah."],
        ["`ditolak`", "Laporan tidak diteruskan setelah ditinjau."],
    ], [145, 355], styles["small"])
    add_p(story, "Transisi umum yang dijaga controller: `menunggu → diverifikasi/ditolak`; `diverifikasi → diproses/ditolak`; `diproses → selesai/ditolak`. Status selesai/ditolak tidak dibalik lewat endpoint status umum. Jalur teknisi memiliki aturan khusus untuk proses, butuh biaya, dan selesai.", styles["body"])
    add_p(story, "Nilai jam SLA dan batas buka kembali berasal dari konfigurasi; README proyek mencantumkan default prioritas tinggi/sedang/rendah 24/72/168 jam dan jendela buka kembali 30 hari. Konfigurasi produksi dapat mengubah nilai tersebut.", styles["body"])

    add_p(story, "5. Alur kerja modul pendukung", styles["h1"])
    add_p(story, "<b>Pemeliharaan berkala:</b> admin membuat rencana untuk satu sarana, menetapkan interval dan tanggal jatuh tempo; scheduler mengirim pengingat harian pukul 07:00; teknisi/admin mencatat kondisi dan catatan pemeriksaan; sistem menyimpan log, memperbarui kondisi aset, lalu menjadwalkan pemeriksaan berikutnya.", styles["body"])
    add_p(story, "<b>Inventaris:</b> penerimaan menambah stok dan membuat mutasi `incoming`; pemakaian pada work order mengurangi stok dan membuat mutasi `outgoing`. Tabel penghubung menyimpan jumlah sparepart pada work order.", styles["body"])
    add_p(story, "<b>Anggaran/pengadaan:</b> `annual_budgets` menyimpan pagu per tahun; `pengajuan_biayas` menyimpan alur pemeriksaan/persetujuan/pencairan; `vendors` menyimpan pemasok dan `procurement_records` menyimpan catatan transaksi pengadaan.", styles["body"])
    add_p(story, "<b>Notifikasi:</b> pemberitahuan in-app tercatat di `notifikasis`; pengiriman kanal tercatat di `notification_deliveries`. WhatsApp dikirim oleh job antrean `SendWhatsAppMessage`; worker harus berjalan. Pemeriksaan SLA berjalan tiap 15 menit.", styles["body"])
    add_p(story, "<b>Laporan:</b> modul laporan membentuk keluaran PDF, Excel, atau cetak untuk work order, anggaran, dan riwayat aset sesuai pemeriksaan hak akses.", styles["body"])

    add_p(story, "6. Memahami ERD dan database", styles["h1"])
    add_p(story, "ERD terlampir berfokus pada 24 tabel domain SIPRAS. `PK` adalah primary key, `FK` adalah foreign key. Tabel inti pengaduan bernama `pengaduans`; sarana bernama `saranas`; work order bernama `perintah_kerjas`—nama tersebut mengikuti model dan migration yang ada.", styles["body"])
    add_table(story, [
        ["Kelompok data", "Tabel dan perannya"],
        ["Pengguna/akses", "`users`, `api_access_tokens`, `technician_availabilities`."],
        ["Master sarana", "`kategoris`, `saranas`, `facility_maintenance_plans`, `facility_maintenance_logs`."],
        ["Pengaduan", "`pengaduans`, `pengaduan_attachments`, `tanggapans`, `ratings`."],
        ["Pekerjaan/inventaris", "`perintah_kerjas`, `work_order_checklists`, `work_order_spare_parts`, `spare_parts`, `spare_part_movements`."],
        ["Biaya/pengadaan", "`annual_budgets`, `pengajuan_biayas`, `vendors`, `procurement_records`."],
        ["Komunikasi/audit", "`notifikasis`, `notification_deliveries`, `aktivitass`, `faqs`."],
    ], [145, 355], styles["small"])
    add_p(story, "Contoh baca relasi: satu pengaduan dibuat oleh satu user; satu pengaduan dapat memiliki lampiran dan riwayat tanggapan; sebuah pengaduan memiliki paling banyak satu work order menurut constraint unik; satu work order dapat memiliki banyak checklist dan pengajuan biaya. Tabel `work_order_spare_parts` menghubungkan work order dan sparepart.", styles["body"])
    add_p(story, "Kebijakan FK yang tampak di skema: `CASCADE` menghapus detail turunan ketika induk dihapus; `SET NULL` menjaga catatan tetap ada tetapi mengosongkan relasi aktor opsional; `RESTRICT` mencegah penghapusan master yang masih dipakai. Contoh: work order dibatasi satu per pengaduan; maintenance plan satu per sarana; rating satu per pengaduan.", styles["body"])
    add_p(story, "Tabel internal Laravel seperti `jobs`, `failed_jobs`, `sessions`, `cache`, `migrations`, `password_reset_tokens`, dan `job_batches` tidak digambar sebagai entitas domain; tabel itu mendukung framework/operasional.", styles["body"])

    add_p(story, "7. Alur kode: dari klik sampai tersimpan", styles["h1"])
    add_table(story, [
        ["Langkah", "Lapisan dan contoh lokasi"],
        ["1. Permintaan masuk", "`routes/web.php` untuk web/QR sarana; `routes/api.php` untuk REST API v1."],
        ["2. Autentikasi/izin", "Web melewati auth, user aktif, ganti password bila diwajibkan, dan role. API memeriksa bearer token, hash token, masa berlaku, serta status akun."],
        ["3. Validasi dan aksi", "`ComplaintController`, `DispatcherController`, `TechnicianController`, `WorkOrderController`, `RepairCostController`, dan controller modul terkait."],
        ["4. Proses bisnis", "Controller memeriksa pemilik/peran/transisi status; operasi terkait stok dan status penting dijalankan dalam `DB::transaction`."],
        ["5. Penyimpanan", "Model Eloquent memetakan tabel (`Complaint` ke `pengaduans`, `Facility` ke `saranas`, dll); database menjaga PK/FK/unique constraints."],
        ["6. Efek lanjutan", "Foto privat di storage; notifikasi in-app, email, WhatsApp melalui job antrean; browser menerima halaman/redirect atau API menerima JSON."],
    ], [125, 375], styles["small"])
    add_p(story, "Alur sederhana yang mudah diingat: <b>Route → Middleware → Controller → Validasi/Izin → Model & Database → Storage/Notifikasi → Response.</b> Tidak semua aksi memakai service terpisah; pola yang terlihat banyak memakai controller Laravel dan model Eloquent.", styles["body"])

    add_p(story, "8. File kode yang paling penting dipahami", styles["h1"])
    add_bullets(story, [
        "`routes/web.php` — rute halaman web dan pemetaan modul/peran.",
        "`routes/api.php` dan `app/api/Middleware/AuthenticateApiToken.php` — endpoint API v1 dan autentikasi token.",
        "`app/Http/Controllers/ComplaintController.php` — pengajuan, pelacakan, tanggapan, penutupan, konfirmasi, buka kembali, rating.",
        "`app/Http/Controllers/DispatcherController.php` dan `TechnicianController.php` — verifikasi, disposisi, kapasitas, pembaruan tugas teknisi.",
        "`app/Http/Controllers/WorkOrderController.php` — checklist pekerjaan.",
        "`app/Http/Controllers/RepairCostController.php` dan `ProcurementController.php` — siklus biaya dan pencatatan pengadaan.",
        "`app/Http/Controllers/FacilityMaintenanceController.php` dan `SparePartController.php` — perawatan aset dan persediaan.",
        "`app/Http/Controllers/FacilityController.php` dan `resources/views/facilities/scan.blade.php` — QR sarana, halaman publik, dan tautan ke formulir laporan.",
        "`app/Models/` — relasi Eloquent dan tabel; `database/migrations/` — struktur database evolusioner.",
        "`app/Jobs/SendWhatsAppMessage.php`, `app/Services/WhatsAppNotifier.php`, `routes/console.php` — pengiriman WA dan jadwal otomatis.",
        "`resources/views/` — halaman Blade; `app/Http/Controllers/ReportController.php` — keluaran PDF/Excel/cetak.",
    ], styles["bullet"])

    add_p(story, "9. Operasional yang perlu disebut saat demo", styles["h1"])
    add_bullets(story, [
        "Pastikan web server mengarah ke folder `public/`, database dan `.env` telah dikonfigurasi, lalu jalankan migration dan build aset.",
        "Worker antrean wajib hidup agar job WhatsApp diproses: `php artisan queue:work --tries=3 --timeout=60`.",
        "Scheduler wajib dipanggil tiap menit oleh cron/Task Scheduler agar tugas berkala (termasuk SLA dan pengingat pemeliharaan) berjalan.",
        "Token `FONNTE_TOKEN` dan konfigurasi email diperlukan untuk kanal terkait; tanpa token WA, pemberitahuan tetap tersedia di dalam aplikasi dan status pengiriman dicatat.",
        "Perintah pemeriksaan yang didokumentasikan proyek: `php artisan schedule:list`, `php artisan about`, dan `php artisan test --compact`.",
    ], styles["bullet"])

    add_p(story, "10. Naskah presentasi yang mudah dihafal", styles["h1"])
    add_p(story, "“SIPRAS adalah Sistem Informasi Pengaduan dan Pemeliharaan Sarana Prasarana sekolah. Sistem ini menghubungkan pelapor, admin, teknisi, bendahara, dan pimpinan. Pelapor mengirim pengaduan beserta bukti. Admin memverifikasi, menentukan prioritas dan SLA, lalu menugaskan teknisi. Teknisi mengerjakan perintah kerja, checklist, dan kebutuhan sparepart. Jika ada biaya tambahan, pengajuan diperiksa bendahara, disetujui kepala sekolah, lalu dicairkan bendahara. Setelah perbaikan, teknisi mengunggah foto hasil; pelapor mengonfirmasi dan dapat memberi penilaian. Semua status, bukti, notifikasi, pemeliharaan berkala, serta laporan tersimpan terstruktur. Secara teknis, Laravel menangani route dan hak akses, model Eloquent menghubungkan data ke MySQL, dan API token melayani aplikasi mobile.”", styles["script"])
    add_p(story, "Kata kunci urutan: <b>Lapor → Verifikasi → Tugaskan → Kerjakan → Buktikan → Konfirmasi → Nilai.</b>", styles["body"])

    add_p(story, "11. Pertanyaan penguji dan jawaban ringkas", styles["h1"])
    add_table(story, [
        ["Pertanyaan", "Jawaban singkat"],
        ["Apa masalah yang diselesaikan?", "Pengaduan sarana tercatat rapi, bisa dilacak, ditugaskan, dan diselesaikan dengan bukti serta riwayat."],
        ["Siapa yang boleh mengubah status?", "Pelapor membuat/menindaklanjuti pengaduannya; admin berwenang memverifikasi; teknisi yang ditugaskan memperbarui progres. Controller memeriksa role, kepemilikan, dan transisinya."],
        ["Bagaimana mencegah laporan selesai tanpa bukti?", "Jalur teknisi mensyaratkan foto sesudah perbaikan sebelum status selesai."],
        ["Apa fungsi work order?", "Menerjemahkan pengaduan terverifikasi menjadi tugas teknisi dengan checklist, tindakan, sparepart, dan status kerja."],
        ["Bagaimana biaya dikontrol?", "Pengajuan mempunyai status dan pencatat aktor; bendahara verifikasi, kepala sekolah setuju, bendahara mencairkan dengan foto nota."],
        ["Apa fungsi ERD?", "Menunjukkan tabel, primary/foreign key, dan relasi agar aliran data dan integritas database mudah dijelaskan."],
        ["Apa yang terjadi jika teknisi memakai sparepart?", "Stok dikurangi dalam transaksi; pemakaian dan mutasi dicatat, dan stok minim menimbulkan notifikasi."],
        ["Bagaimana notifikasi WA berjalan?", "Aplikasi membuat notifikasi; pengiriman WhatsApp dimasukkan ke antrean dan diproses worker. In-app menjadi kanal pencatatan di sistem."],
        ["Bagaimana API dilindungi?", "Endpoint API yang dilindungi memerlukan Bearer token yang dicocokkan melalui hash, belum kedaluwarsa, dan terhubung ke akun aktif."],
        ["Bagaimana pemeliharaan rutin dicatat?", "Admin membuat jadwal; sistem mengingatkan saat jatuh tempo; pelaksana menyimpan hasil inspeksi dan sistem membuat jadwal berikutnya."],
        ["Apa yang dilakukan jika hasil belum beres?", "Pelapor dapat membuka kembali dalam jendela yang dikonfigurasi (default 30 hari) dengan alasan; status kembali diproses."],
    ], [175, 325], styles["small"])

    add_p(story, "12. Ringkasan hafalan dan batas penjelasan", styles["h1"])
    add_p(story, "<b>Kalimat satu napas:</b> “SIPRAS menerima laporan, memverifikasi dan menugaskan, membantu teknisi memperbaiki, lalu menyimpan bukti, biaya, notifikasi, dan evaluasinya.”", styles["script"])
    add_p(story, "Bedakan status pengaduan dari status work order; jangan mengatakan WhatsApp terkirim saat worker/layanan belum tersedia; jangan menyebut semua fitur bebas dipakai seluruh peran; dan jelaskan bahwa diagram ERD menyederhanakan field agar hubungan mudah dibaca. Nilai SLA dan batas re-open mengikuti konfigurasi lingkungan.", styles["body"])
    add_p(story, "Sumber fakta: route, controller, model, migration, konfigurasi, dan README dalam repositori SIPRAS. Panduan ini tidak memasukkan data pengguna atau kredensial.", styles["small"])

    document = SimpleDocTemplate(
        str(OUT / "panduan-sipras.pdf"),
        pagesize=A4,
        rightMargin=42,
        leftMargin=42,
        topMargin=44,
        bottomMargin=48,
        title="Panduan Sistem SIPRAS",
        author="SIPRAS",
    )
    document.build(story, onFirstPage=guide_footer, onLaterPages=guide_footer)


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)
    build_erd()
    build_flowchart()
    build_guide()
    for output in sorted(OUT.iterdir()):
        if output.suffix in {".pdf", ".png", ".drawio"}:
            print(f"{output.name}: {output.stat().st_size:,} bytes")


if __name__ == "__main__":
    main()
