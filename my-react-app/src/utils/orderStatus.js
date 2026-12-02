export const STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled']

/** Mirrors the state machine enforced by Laravel (OrderStatus::allowedTransitions). */
export const TRANSITIONS = {
  pending: ['confirmed', 'cancelled'],
  confirmed: ['processing', 'cancelled'],
  processing: ['shipped', 'cancelled'],
  shipped: ['delivered'],
  delivered: [],
  cancelled: [],
}

/** Happy-path order used by the progress tracker. */
export const FLOW = ['pending', 'confirmed', 'processing', 'shipped', 'delivered']

export const ACTION_LABEL = {
  confirmed: 'Confirm order',
  processing: 'Start processing',
  shipped: 'Mark as shipped',
  delivered: 'Mark as delivered',
  cancelled: 'Cancel order',
}

/**
 * الاسم الذي يراه الزبون. المسؤول يضغط "Approve" فتصبح الحالة confirmed،
 * ونعرضها للزبون باسم "Approved" دون تغيير القيمة المخزّنة في قاعدة البيانات.
 */
export const DISPLAY_LABEL = {
  pending: 'Pending',
  confirmed: 'Approved',
  processing: 'Processing',
  shipped: 'Shipped',
  delivered: 'Delivered',
  cancelled: 'Cancelled',
}

export const displayStatus = (status) => DISPLAY_LABEL[status] ?? status
