/** The one past-paper PDF free for everyone as a sample; the rest are Pro (config bcs_papers.free_pdf on the server). */
export const FREE_PDF_PAPER = 50

export const pdfIsFree = (number) => Number(number) === FREE_PDF_PAPER
