import { describe, it, expect } from 'vitest'
import { caseCode, caseNumber } from '../caseCode'

describe('caseCode', () => {
  it('turns a number into a code with six digits', () => {
    expect(caseCode(42)).toBe('WF000042')
    expect(caseCode(201)).toBe('WF000201')
  })

  it('turns a code back into its number', () => {
    expect(caseNumber('WF000042')).toBe(42)
  })
})
