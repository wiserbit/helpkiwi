export const helpPopoverPositions = [
    'top', 'bottom', 'right', 'left',
    'top-right', 'top-left', 'bottom-right', 'bottom-left',
]

export function helpPopoverPosition(position, trigger, panel, viewport) {
    if (!helpPopoverPositions.includes(position)) {
        throw new RangeError(`Unsupported help popover position: ${position}`)
    }

    const gap = 8
    const margin = 8
    let [side, alignment] = position.split('-')
    const vertical = side === 'top' || side === 'bottom'
    const before = vertical ? trigger.top : trigger.left
    const after = vertical ? viewport.height - trigger.bottom : viewport.width - trigger.right
    const size = vertical ? panel.height : panel.width
    const available = side === 'top' || side === 'left' ? before : after
    const opposite = side === 'top' || side === 'left' ? after : before

    if (available < size + gap + margin && opposite > available) {
        side = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' }[side]
    }

    let left
    let top
    if (vertical) {
        left = alignment === 'right' ? trigger.left
            : alignment === 'left' ? trigger.right - panel.width
                : (trigger.left + trigger.right - panel.width) / 2
        top = side === 'top' ? trigger.top - panel.height - gap : trigger.bottom + gap
    } else {
        left = side === 'left' ? trigger.left - panel.width - gap : trigger.right + gap
        top = (trigger.top + trigger.bottom - panel.height) / 2
    }

    return {
        left: Math.max(margin, Math.min(left, viewport.width - panel.width - margin)),
        top: Math.max(margin, Math.min(top, viewport.height - panel.height - margin)),
    }
}
