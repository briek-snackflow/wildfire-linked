import { api } from '@/lib/api'

// De RSS-feeds (GET /api/v1/feeds). url is bv. /feeds/provincie/limburg.xml.
// De feeds zelf zijn XML-bestanden die de backend opnieuw schrijft als er een brand bijkomt.
export type FeedGroup = 'alle' | 'provincie' | 'vegetatie'

export interface Feed {
  group: FeedGroup
  title: string
  url: string
}

export async function fetchFeeds(): Promise<Feed[]> {
  const response = await api('/feeds')

  if (!response.ok) {
    throw new Error('De lijst met feeds kon niet geladen worden.')
  }

  return (await response.json()).data
}
