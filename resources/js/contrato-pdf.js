// Contrato de adhesión llenado -> PDF tamaño carta, una hoja (.ch-pagina) por página.
// Se carga solo al pulsar "Descargar PDF" o "Imprimir" (import dinámico en app.js): jsPDF y html2canvas pesan.
import { jsPDF } from 'jspdf';
import html2canvas from 'html2canvas-pro';

// Quita caracteres que Windows no acepta en nombres de archivo
const limpiarNombre = (archivo) => archivo.replace(/[<>:"/\\|?*\u0000-\u001f]+/g, ' ').replace(/\s+/g, ' ').trim() || 'Contrato';

/**
 * @param {HTMLElement} hojas  contenedor con las .ch-pagina, a tamaño real (sin zoom) y ya rellenadas
 * @param {string} titulo      título del documento (sale como nombre del trabajo de impresión)
 */
async function armarPdf(hojas, titulo) {
    const pdf = new jsPDF({ unit: 'in', format: 'letter', orientation: 'portrait', compress: true });
    const paginas = [...hojas.querySelectorAll('.ch-pagina')];

    for (const [i, pagina] of paginas.entries()) {
        // Escala 2.5: el texto de 11px se lee nítido al imprimir el PDF
        const lienzo = await html2canvas(pagina, { scale: 2.5, backgroundColor: '#ffffff', useCORS: true, logging: false });
        if (i > 0) pdf.addPage('letter', 'portrait');
        const alto = (8.5 * lienzo.height) / lienzo.width; // mismo ancho que la carta, alto proporcional
        pdf.addImage(lienzo.toDataURL('image/jpeg', 0.95), 'JPEG', 0, 0, 8.5, alto, undefined, 'FAST');
    }

    pdf.setProperties({ title: titulo });
    // Al imprimir, Chrome/Brave/Acrobat ya traen marcado:
    //  - doble cara por el lado largo: hoja 1 al frente y hoja 2 atrás; la 3 (pagaré) cae sola en otra hoja
    //  - tamaño real, sin "ajustar al área de impresión" (igual que la vista previa)
    pdf.viewerPreferences({ Duplex: 'DuplexFlipLongEdge', PrintScaling: 'None', DisplayDocTitle: true });
    return pdf;
}

/** Descarga el contrato en PDF */
export async function hojasAPdf(hojas, archivo) {
    const nombre = limpiarNombre(archivo);
    (await armarPdf(hojas, nombre)).save(nombre + '.pdf');
}

// Marco de la impresión anterior. No se quita al terminar: si se quita con el diálogo abierto,
// Chrome lo cierra, y un PDF no avisa cuando el diálogo se cierra (no hay afterprint).
let anterior = null;

/**
 * Abre el diálogo de impresión con el contrato en PDF (no en HTML): el navegador solo toma
 * la doble cara por defecto de un PDF. Resuelve cuando el diálogo ya se abrió.
 */
export async function imprimirHojas(hojas, archivo) {
    const pdf = await armarPdf(hojas, limpiarNombre(archivo));
    if (anterior) {
        anterior.marco.remove();
        URL.revokeObjectURL(anterior.url);
        anterior = null;
    }
    const url = URL.createObjectURL(pdf.output('blob'));
    const marco = document.createElement('iframe');
    anterior = { marco, url };
    marco.setAttribute('aria-hidden', 'true');
    marco.tabIndex = -1;
    // 1px y transparente, no oculto: con display:none o visibility:hidden el visor de PDF no carga
    marco.style.cssText = 'position:fixed;right:0;bottom:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none';

    await new Promise((listo, fallo) => {
        marco.onload = () => {
            try {
                marco.contentWindow.focus();
                marco.contentWindow.print();
                listo();
            } catch (e) {
                fallo(e);
            }
        };
        marco.src = url;
        document.body.appendChild(marco);
    });
}
