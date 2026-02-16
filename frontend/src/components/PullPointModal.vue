<template>
  <div v-if="open" class="modalOverlay" @click.self="emit('close')">
    <div class="modalCard">
      <div class="modalHeader">
        <div class="modalTitle">
          Pull Point Form
          <span v-if="Number(form.is_deleted) === 1" class="pillDeleted">DELETED</span>
        </div>
        <button class="iconBtn" @click="emit('close')" aria-label="Close">✕</button>
      </div>

      <div class="modalBody">
        <div class="formColWrap">
          <div class="row">
            <div class="lbl">Job Name:</div>
            <div class="ctl">
              <input class="input inputMed" v-model.trim="form.pp_job" type="text" />
            </div>
          </div>

          <div class="row">
            <div class="lbl">Latitude:</div>
            <div class="ctl coordRow">
              <input
                  class="input coordInput"
                  v-model.number="form.pp_latitude"
                  type="number"
                  step="any"
                  placeholder="Latitude"
              />
              <div class="inlineLbl">Longitude:</div>
              <input
                  class="input coordInput"
                  v-model.number="form.pp_longitude"
                  type="number"
                  step="any"
                  placeholder="Longitude"
              />
            </div>
          </div>

          <div class="row">
            <div class="lbl">Primary Contact:</div>
            <div class="ctl">
              <v-select
                  v-model="primarySelected"
                  :options="primaryOptions"
                  :loading="primaryLoading"
                  placeholder="Search contacts…"
                  @search="onSearchPrimary"
              />
            </div>
          </div>

          <div class="row">
            <div class="lbl">Secondary Contact:</div>
            <div class="ctl">
              <v-select
                  v-model="secondarySelected"
                  :options="secondaryOptions"
                  :loading="secondaryLoading"
                  placeholder="Search contacts…"
                  @search="onSearchSecondary"
              />
            </div>
          </div>

          <div class="row alignTop">
            <div class="lbl">Site Rules and Workflow:</div>
            <div class="ctl">
              <textarea class="textarea" v-model.trim="form.instructions" rows="6"></textarea>
            </div>
          </div>
        </div>

        <div v-if="error" class="err" style="margin-top:12px;">
          {{ error }}
        </div>
      </div>

      <div class="modalFooter">
        <div class="actions">
          <button
              v-if="!isNew && Number(form.is_deleted) === 0"
              class="btnDanger"
              :disabled="saving"
              @click="onDelete"
          >
            Delete
          </button>
          <button
              v-if="!isNew && Number(form.is_deleted) === 1"
              class="btn"
              :disabled="saving"
              @click="onRestore"
          >
            Restore
          </button>
        </div>

        <div class="actions">
          <button class="btnPrimary" :disabled="saving || !canSave" @click="onSave">
            {{ saving ? 'Saving…' : 'Save and return' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import {
  createPullPoint,
  updatePullPoint,
  softDeletePullPoint,
  restorePullPoint,
  searchContacts,
  getContact,
} from '../api/pull_points.js'

const props = defineProps({
  open: { type: Boolean, default: false },
  row: { type: Object, default: null },
})

const emit = defineEmits(['close', 'saved'])

const saving = ref(false)
const error = ref('')

const form = reactive({
  id_pull_point: null,
  pp_job: '',
  pp_latitude: 0,
  pp_longitude: 0,
  instructions: '',
  is_deleted: 0,
})

const isNew = computed(() => !form.id_pull_point)
const canSave = computed(() => String(form.pp_job || '').trim().length > 0)

// v-model holds the whole option object: { value:number, label:string } OR null
const primarySelected = ref(null)
const secondarySelected = ref(null)

// options list: [{value,label}]
const primaryOptions = ref([])
const secondaryOptions = ref([])
const primaryLoading = ref(false)
const secondaryLoading = ref(false)

function unwrap(res) {
  if (Array.isArray(res)) return res
  if (res && typeof res === 'object' && 'data' in res) return res.data
  return res
}

function normId(v) {
  const n = Number(v || 0)
  return Number.isFinite(n) && n > 0 ? Math.trunc(n) : null
}

function toOption(c) {
  const id = normId(c?.id)
  if (!id) return null
  const fn = String(c?.first_name ?? '').trim()
  const ln = String(c?.last_name ?? '').trim()
  const label = `${fn} ${ln}`.trim() || `Contact #${id}`
  return { value: id, label }
}

function upsert(listRef, opt) {
  if (!opt) return
  const id = normId(opt.value)
  if (!id) return
  const i = listRef.value.findIndex(o => Number(o.value) === id)
  if (i >= 0) listRef.value[i] = opt
  else listRef.value.unshift(opt)
}

/**
 * IMPORTANT:
 * On EDIT, you seeded selected with Contact #ID.
 * This function fetches the real name and REPLACES selected (so UI shows name).
 */
async function hydrateSelected(which) {
  const selectedRef = which === 'primary' ? primarySelected : secondarySelected
  const listRef = which === 'primary' ? primaryOptions : secondaryOptions

  const id = normId(selectedRef.value?.value)
  if (!id) return

  try {
    const c = unwrap(await getContact(id))
    const opt = toOption(c) || { value: id, label: `Contact #${id}` }
    // ✅ Replace selected object so component shows proper label
    selectedRef.value = opt
    // ✅ Ensure it's present in dropdown options too
    upsert(listRef, opt)
  } catch {
    const opt = { value: id, label: `Contact #${id}` }
    selectedRef.value = opt
    upsert(listRef, opt)
  }
}

async function loadPrimary(term = '') {
  primaryLoading.value = true
  try {
    const arr = unwrap(await searchContacts(term))
    primaryOptions.value = (Array.isArray(arr) ? arr : []).map(toOption).filter(Boolean)
    // keep selected visible
    if (primarySelected.value) upsert(primaryOptions, primarySelected.value)
  } finally {
    primaryLoading.value = false
  }
}

async function loadSecondary(term = '') {
  secondaryLoading.value = true
  try {
    const arr = unwrap(await searchContacts(term))
    secondaryOptions.value = (Array.isArray(arr) ? arr : []).map(toOption).filter(Boolean)
    if (secondarySelected.value) upsert(secondaryOptions, secondarySelected.value)
  } finally {
    secondaryLoading.value = false
  }
}

let t1 = null
let t2 = null
function onSearchPrimary(term) {
  clearTimeout(t1)
  t1 = setTimeout(() => loadPrimary(term || ''), 250)
}
function onSearchSecondary(term) {
  clearTimeout(t2)
  t2 = setTimeout(() => loadSecondary(term || ''), 250)
}

watch(
    () => props.open,
    async (v) => {
      if (!v) return
      error.value = ''

      const r = props.row

      if (!r) {
        Object.assign(form, {
          id_pull_point: null,
          pp_job: '',
          pp_latitude: 0,
          pp_longitude: 0,
          instructions: '',
          is_deleted: 0,
        })
        primarySelected.value = null
        secondarySelected.value = null
        await Promise.all([loadPrimary(''), loadSecondary('')])
        return
      }

      Object.assign(form, {
        id_pull_point: r.id_pull_point ?? null,
        pp_job: r.pp_job ?? '',
        pp_latitude: Number(r.pp_latitude ?? 0),
        pp_longitude: Number(r.pp_longitude ?? 0),
        instructions: r.instructions ?? '',
        is_deleted: Number(r.is_deleted ?? 0),
      })

      const pid = normId(r.primary_contact_id)
      const sid = normId(r.secondary_contact_id)

      // seed quickly so UI doesn't look empty, then hydrate to real name
      primarySelected.value = pid ? { value: pid, label: `Contact #${pid}` } : null
      secondarySelected.value = sid ? { value: sid, label: `Contact #${sid}` } : null

      await Promise.all([loadPrimary(''), loadSecondary('')])
      await Promise.all([hydrateSelected('primary'), hydrateSelected('secondary')])
    },
    { immediate: true }
)

function payload() {
  return {
    pp_job: String(form.pp_job || '').trim(),
    pp_latitude: Number(form.pp_latitude ?? 0),
    pp_longitude: Number(form.pp_longitude ?? 0),
    instructions: String(form.instructions || '').trim() || null,
    primary_contact_id: normId(primarySelected.value?.value),
    secondary_contact_id: normId(secondarySelected.value?.value),
  }
}

async function onSave() {
  saving.value = true
  error.value = ''
  try {
    const res = isNew.value
        ? await createPullPoint(payload())
        : await updatePullPoint(form.id_pull_point, payload())

    emit('saved', res)
    emit('close')
  } catch (e) {
    error.value = e?.message || String(e)
  } finally {
    saving.value = false
  }
}

async function onDelete() {
  saving.value = true
  error.value = ''
  try {
    await softDeletePullPoint(form.id_pull_point)
    emit('saved')
    emit('close')
  } catch (e) {
    error.value = e?.message || String(e)
  } finally {
    saving.value = false
  }
}

async function onRestore() {
  saving.value = true
  error.value = ''
  try {
    await restorePullPoint(form.id_pull_point)
    emit('saved')
    emit('close')
  } catch (e) {
    error.value = e?.message || String(e)
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
.formColWrap { display:flex; flex-direction:column; gap:12px; }
.row { display:grid; grid-template-columns:180px 1fr; align-items:center; gap:12px; }
.alignTop { align-items:start; }
.lbl { text-align:right; font-weight:900; font-size:13px; color:#111827; white-space:nowrap; }
.ctl { width:100%; }
.inputMed { max-width:360px; }
.coordRow { display:flex; align-items:center; gap:12px; flex-wrap:nowrap; }
.coordInput { max-width:180px; }
.inlineLbl { font-weight:900; font-size:13px; color:#111827; white-space:nowrap; }
.textarea { min-height:240px; resize:vertical; }
</style>
