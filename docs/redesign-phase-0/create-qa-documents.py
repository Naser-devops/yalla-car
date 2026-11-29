from pathlib import Path
from reportlab.pdfgen import canvas
from reportlab.lib.pagesizes import A4

out = Path(__file__).parent / 'qa-fixtures'
out.mkdir(exist_ok=True)
for kind in ['company_registration', 'business_license', 'transport_license', 'signatory_id', 'bank_proof']:
    doc = canvas.Canvas(str(out / (kind + '.pdf')), pagesize=A4)
    doc.setTitle('SYNTHETIC QA FIXTURE - ' + kind)
    doc.setFillColorRGB(.65, .12, .12)
    doc.setFont('Helvetica-Bold', 23)
    doc.drawString(48, 770, 'SYNTHETIC QA DOCUMENT')
    doc.setFont('Helvetica-Bold', 14)
    doc.drawString(48, 737, 'NOT A REAL LICENSE, ID OR BANK DOCUMENT')
    doc.setFillColorRGB(.1, .13, .12)
    lines = [
        'Purpose: local YALLA CAR Phase 0 interface audit only.',
        'Company: Yalla Phase 0 QA Company',
        'Fixture registration: QA-PHASE0-20261128',
        'Document category: ' + kind,
        'Created: 28 November 2026',
        'Contains no actual identity, license, signature or banking data.',
        'This file has no legal validity and must never be used in production.',
        'Upload and review through the existing local application UI only.',
    ]
    doc.setFont('Helvetica', 12)
    for i, line in enumerate(lines):
        doc.drawString(48, 670-i*30, line)
    doc.setStrokeColorRGB(.65, .12, .12)
    doc.rect(36, 385, 523, 410)
    doc.showPage()
    doc.save()
print('Created five labelled synthetic QA fixtures.')
