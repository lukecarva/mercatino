import { describe, it, expect } from 'vitest'
import {
  formatCurrency,
  formatDate,
  formatRelativeDate,
  convertSize,
  formatLotCode,
} from './formatters'

describe('formatCurrency', () => {
  it('formata centavos para BRL', () => {
    expect(formatCurrency(42000)).toBe('R$ 420,00')
  })
  it('formata zero corretamente', () => {
    expect(formatCurrency(0)).toBe('R$ 0,00')
  })
  it('retorna "—" para null', () => {
    expect(formatCurrency(null)).toBe('—')
  })
  it('retorna "—" para undefined', () => {
    expect(formatCurrency(undefined)).toBe('—')
  })
  it('formata valores grandes', () => {
    expect(formatCurrency(1000000)).toBe('R$ 10.000,00')
  })
})

describe('formatLotCode', () => {
  it('gera código com 5 dígitos zerados', () => {
    expect(formatLotCode(1)).toBe('#AR-00001')
    expect(formatLotCode(4821)).toBe('#AR-04821')
    expect(formatLotCode(99999)).toBe('#AR-99999')
  })
  it('retorna string vazia para falsy', () => {
    expect(formatLotCode(null)).toBe('')
    expect(formatLotCode(0)).toBe('')
    expect(formatLotCode(undefined)).toBe('')
  })
})

describe('convertSize', () => {
  it('converte tamanhos BR → EU', () => {
    expect(convertSize('M', 'EU')).toBe('M')
    expect(convertSize('G', 'EU')).toBe('L')
    expect(convertSize('PP', 'EU')).toBe('XS')
  })
  it('converte tamanhos BR → US', () => {
    expect(convertSize('GG', 'US')).toBe('XL')
    expect(convertSize('P', 'US')).toBe('S')
  })
  it('retorna o valor original se não encontrar conversão', () => {
    expect(convertSize('ESPECIAL', 'EU')).toBe('ESPECIAL')
  })
  it('retorna null/undefined como recebeu', () => {
    expect(convertSize(null, 'EU')).toBe(null)
    expect(convertSize(undefined, 'EU')).toBe(undefined)
  })
})

describe('formatDate', () => {
  it('formata data ISO para pt-BR', () => {
    // Usa noon UTC para evitar variação de fuso horário
    const result = formatDate('2024-03-15T12:00:00Z')
    expect(result).toMatch(/15/)
    expect(result).toMatch(/2024/)
  })
  it('retorna "—" para string vazia', () => {
    expect(formatDate('')).toBe('—')
    expect(formatDate(null)).toBe('—')
  })
})
