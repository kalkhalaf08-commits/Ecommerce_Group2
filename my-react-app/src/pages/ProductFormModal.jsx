import { useState } from 'react'
import { setStock } from '../api/inventory.js'
import { createProduct, updateProduct } from '../api/products.js'
import ErrorBanner from '../components/ErrorBanner.jsx'
import Modal from '../components/Modal.jsx'
import { useToast } from '../hooks/useToast.js'

function FieldError({ errors, name }) {
  const messages = errors[name]
  return messages ? <small className="field-error">{messages.join(' ')}</small> : null
}

/**
 * يحوّل الحقول والصورة إلى FormData لأن الملفات لا تُرسل داخل JSON.
 * الحقول المنطقية تُرسل '1' أو '0' كما يفهمها Laravel في قاعدة boolean.
 */
function toFormData(fields, file) {
  const form = new FormData()
  Object.entries(fields).forEach(([key, value]) => {
    if (value === null || value === undefined) return
    form.append(key, typeof value === 'boolean' ? (value ? '1' : '0') : value)
  })
  if (file) form.append('image', file)
  return form
}

/** Create (product = null) or edit a product. A new product can also get its first stock level. */
export default function ProductFormModal({ product, onClose, onSaved }) {
  const toast = useToast()
  const editing = Boolean(product)

  const [form, setForm] = useState({
    sku: product?.sku ?? '',
    name: product?.name ?? '',
    description: product?.description ?? '',
    price: product?.price ?? '',
    is_active: product?.is_active ?? true,
    initialStock: '',
  })
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  // صورة اختيارية تُرفع مع الإنشاء فقط (الإنشاء هو المطلوب في Requirement 4)
  const [image, setImage] = useState(null)

  const set = (field) => (event) =>
    setForm((current) => ({
      ...current,
      [field]: event.target.type === 'checkbox' ? event.target.checked : event.target.value,
    }))

  async function onSubmit(event) {
    event.preventDefault()
    setBusy(true)
    setError(null)

    const body = {
      sku: form.sku.trim(),
      name: form.name.trim(),
      description: form.description.trim() || null,
      price: Number(form.price).toFixed(2),
      is_active: form.is_active,
    }

    try {
      if (editing) {
        await updateProduct(product.id, body)
        toast.success(`Product “${body.name}” updated.`)
      } else {
        const { data: created } = await createProduct(image ? toFormData(body, image) : body)
        toast.success(`Product “${created.name}” created.`)

        if (form.initialStock !== '') {
          try {
            await setStock(created.id, Number(form.initialStock))
            toast.success(`Stock for “${created.name}” set to ${form.initialStock}.`)
          } catch (stockError) {
            toast.error(`Product created, but setting its stock failed: ${stockError.message}`)
          }
        }
      }
      onSaved()
    } catch (e) {
      setError(e)
    } finally {
      setBusy(false)
    }
  }

  const fieldErrors = error?.fieldErrors ?? {}

  return (
    <Modal
      title={editing ? `Edit product #${product.id}` : 'New product'}
      onClose={busy ? () => {} : onClose}
      footer={
        <>
          <button className="btn" type="button" onClick={onClose} disabled={busy}>
            Cancel
          </button>
          <button className="btn btn-primary" type="submit" form="product-form" disabled={busy}>
            {busy ? 'Saving…' : editing ? 'Save changes' : 'Create product'}
          </button>
        </>
      }
    >
      <form id="product-form" onSubmit={onSubmit} className="form-grid">
        {error && !Object.keys(fieldErrors).length && <ErrorBanner error={error} />}

        <label className="field">
          <span>SKU</span>
          <input value={form.sku} onChange={set('sku')} maxLength={64} required />
          <FieldError errors={fieldErrors} name="sku" />
        </label>

        <label className="field">
          <span>Price</span>
          <input
            type="number"
            min="0"
            step="0.01"
            value={form.price}
            onChange={set('price')}
            required
          />
          <FieldError errors={fieldErrors} name="price" />
        </label>

        <label className="field span-2">
          <span>Name</span>
          <input value={form.name} onChange={set('name')} maxLength={190} required />
          <FieldError errors={fieldErrors} name="name" />
        </label>

        {!editing && (
          <label className="field span-2">
            <span>Product image (optional)</span>
            <input
              type="file"
              accept="image/jpeg,image/png,image/webp"
              onChange={(event) => setImage(event.target.files?.[0] ?? null)}
            />
            <FieldError errors={fieldErrors} name="image" />
          </label>
        )}

        <label className="field span-2">
          <span>Description</span>
          <textarea rows={3} value={form.description} onChange={set('description')} />
          <FieldError errors={fieldErrors} name="description" />
        </label>

        {!editing && (
          <label className="field">
            <span>Initial stock (optional)</span>
            <input type="number" min="0" step="1" value={form.initialStock} onChange={set('initialStock')} />
            <small className="muted">
              Sent to the inventory service. Without stock the product cannot be ordered.
            </small>
          </label>
        )}

        <label className="field check">
          <input type="checkbox" checked={form.is_active} onChange={set('is_active')} />
          <span>Active (visible to customers)</span>
        </label>
      </form>
    </Modal>
  )
}
