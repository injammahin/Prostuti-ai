/** Exams whose syllabus is part of the page with their questions (the same list as Laravel's ExamPages::MERGED_EXAMS). */
export const MERGED_EXAMS = { ntrca: "/ntrca", "primary-teacher": "/primary-teacher", "combined-bank": "/bank-jobs" }

/** The public page with an exam's syllabus and marks. */
export const syllabusPath = (slug) => MERGED_EXAMS[slug] ?? `/exams/${slug}`
