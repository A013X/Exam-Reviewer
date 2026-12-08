import { expect, test } from '@playwright/test'

// Unique names so the test can run many times against the same database.
const run = Date.now().toString(36)
const student = `Ana García ${run}`
const className = `Year 9 ${run}`
const examTitle = `European capitals ${run}`

test('a teacher creates an exam, marks a student from a photo and sees the results', async ({ page }) => {
  // 1. Add a student
  await page.goto('/students')
  const studentForm = page.getByRole('form', { name: 'Add a student' })
  await studentForm.getByLabel('Name').fill(student)
  await studentForm.getByLabel('Class').fill(className)
  await studentForm.getByRole('button', { name: 'Add student' }).click()
  await expect(page.getByRole('link', { name: student })).toBeVisible()

  // 2. Create an exam with two questions
  await page.getByRole('link', { name: 'Exams' }).click()
  await page.getByRole('link', { name: 'New exam' }).click()
  await page.getByLabel('Title').fill(examTitle)
  await page.getByLabel('Subject').fill('Geography')
  await page.getByLabel('Prompt 1').fill('Capital of France?')
  await page.getByLabel('Correct answer 1').fill('Paris')
  await page.getByRole('button', { name: 'Add question' }).click()
  await page.getByLabel('Prompt 2').fill('Capital of Spain?')
  await page.getByLabel('Correct answer 2').fill('Madrid')
  await page.getByLabel('Marks 2').fill('2')
  await page.getByRole('button', { name: 'Create exam' }).click()
  await expect(page.getByRole('heading', { name: examTitle })).toBeVisible()

  // 3. Fill the answers from a photo (the fake extractor answers "A" to everything)...
  const markForm = page.getByRole('form', { name: 'Mark a student' })
  await markForm.getByLabel('Student').selectOption({ label: `${student} (${className})` })
  await markForm.locator('input[type=file]').setInputFiles({
    name: 'exam.png',
    mimeType: 'image/png',
    buffer: Buffer.from(
      'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==',
      'base64',
    ),
  })
  await expect(markForm.getByText('Found 2 answer(s)')).toBeVisible()
  await expect(markForm.getByLabel('Answer 1')).toHaveValue('A')

  // ...then the teacher reviews and corrects them before marking
  await markForm.getByLabel('Answer 1').fill('paris')
  await markForm.getByLabel('Answer 2').fill('Barcelona')
  await markForm.getByRole('button', { name: 'Mark' }).click()
  await expect(markForm.getByRole('status')).toContainText('Marked: 1 / 3')

  // 4. The results and statistics are updated
  const stats = page.getByTestId('statistics')
  await expect(stats).toContainText('Submissions1')
  await expect(stats).toContainText('33.3%')
  await expect(page.getByRole('row', { name: new RegExp(student) })).toContainText('1 / 3')
  await expect(page.getByText('hardest')).toBeVisible()

  // 5. The student's page shows the result too
  await page.getByRole('link', { name: student }).click()
  await expect(page.getByRole('heading', { name: student })).toBeVisible()
  await expect(page.getByRole('row', { name: new RegExp(examTitle) })).toContainText('33.3%')
})
