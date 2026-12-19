// Contrato de adhesión llenado -> PDF tamaño carta, una hoja (.ch-pagina) por página.
// Se carga solo al pulsar "Descargar PDF" (import dinámico en app.js): jsPDF y html2canvas pesan.
import { jsPDF } from 'jspdf';
import html2canvas from 'html2canvas-pro';

/**
 * @param {HTMLElement} hojas  contenedor con las .ch-pagina, a tamaño real (sin zoom) y ya rellenadas
 * @param {string} archivo     nombre del archivo, sin extensión
 */
export async function hojasAPdf(hojas, archivo) {
    const pdf = new jsPDF({ unit: 'in', format: 'letter', orientation: 'portrait', compress: true });
    const paginas = [...hojas.querySelectorAll('.ch-pagina')];

    for (const [i, pagina] of paginas.entries()) {
        // Escala 2.5: el texto de 11px se lee nítido al imprimir el PDF
        const lienzo = await html2canvas(pagina, { scale: 2.5, backgroundColor: '#ffffff', useCORS: true, logging: false });
        if (i > 0) pdf.addPage('letter', 'portrait');
        const alto = (8.5 * lienzo.height) / lienzo.width; // mismo ancho que la carta, alto proporcional
        pdf.addImage(lienzo.toDataURL('image/jpeg', 0.95), 'JPEG', 0, 0, 8.5, alto, undefined, 'FAST');
    }

    // Quita caracteres que Windows no acepta en nombres de archivo
    const nombre = archivo.replace(/[<>:"/\\|?*\u0000-\u001f]+/g, ' ').replace(/\s+/g, ' ').trim() || 'Contrato';
    pdf.save(nombre + '.pdf');
}
