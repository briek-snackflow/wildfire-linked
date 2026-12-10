const BASE_URL = '/api/v1'

// Alle vragen aan de backend gaan via deze functie. Er is geen login, dus ook geen token.
export async function api(path: string, options: RequestInit = {}): Promise<Response> {
  return fetch(BASE_URL + path, {
    ...options,
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
  })
}
