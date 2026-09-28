import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useUiStore = defineStore('ui', () => {
  const toasts = ref([])
  const modals = ref({})
  let toastId = 0

  function toast(message, type = 'info', duration = 4000) {
    const id = ++toastId
    toasts.value.push({ id, message, type })
    setTimeout(() => dismissToast(id), duration)
    return id
  }

  function toastSuccess(message) { return toast(message, 'success') }
  function toastError(message) { return toast(message, 'error') }
  function toastInfo(message) { return toast(message, 'info') }

  function dismissToast(id) {
    toasts.value = toasts.value.filter((t) => t.id !== id)
  }

  function openModal(name, payload = null) {
    modals.value[name] = { open: true, payload }
  }

  function closeModal(name) {
    modals.value[name] = { open: false, payload: null }
  }

  function isModalOpen(name) {
    return modals.value[name]?.open ?? false
  }

  function getModalPayload(name) {
    return modals.value[name]?.payload ?? null
  }

  // ── Chat popup (persiste durante toda a navegação) ──────────────────
  const chatPopup = ref({
    open: false,
    minimized: false,
    withUser: null,
    product: null,
    messages: [],
  })

  function openChat({ withUser, product = null, messages = [] }) {
    chatPopup.value = { open: true, minimized: false, withUser, product, messages }
  }
  function closeChat() {
    chatPopup.value = { open: false, minimized: false, withUser: null, product: null, messages: [] }
  }
  function toggleChatMinimize() {
    chatPopup.value.minimized = !chatPopup.value.minimized
  }

  return {
    toasts, modals, toast, toastSuccess, toastError, toastInfo, dismissToast,
    openModal, closeModal, isModalOpen, getModalPayload,
    chatPopup, openChat, closeChat, toggleChatMinimize,
  }
})
