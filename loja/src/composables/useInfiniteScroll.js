import { ref, onMounted, onUnmounted } from 'vue'

/**
 * Dispara `onLoadMore` quando o sentinel element entra na viewport.
 * Uso: const { sentinel } = useInfiniteScroll(() => fetchNextPage())
 */
export function useInfiniteScroll(onLoadMore, options = {}) {
  const sentinel = ref(null)
  const { rootMargin = '200px' } = options

  let observer = null

  onMounted(() => {
    observer = new IntersectionObserver(
      (entries) => {
        if (entries[0].isIntersecting) onLoadMore()
      },
      { rootMargin },
    )
    if (sentinel.value) observer.observe(sentinel.value)
  })

  onUnmounted(() => observer?.disconnect())

  return { sentinel }
}
