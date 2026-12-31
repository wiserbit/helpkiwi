import {
    countryName,
    deviceLabel,
    formatDateTime,
    referrerHost,
} from '@/utils/visitorMeta';

const escapeHtml = (value) =>
    String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

const safeUrl = (url) => {
    if (!url || typeof url !== 'string') return null;
    const trimmed = url.trim();
    return /^https?:\/\//i.test(trimmed) ? trimmed : null;
};

const ratingText = (rating) => {
    if (rating === 1) return 'Helpful (Thumbs Up)';
    if (rating === -1) return 'Unhelpful (Thumbs Down)';
    return '';
};

const resolveVisitor = (conversation) => ({
    name: conversation?.visitor_name || conversation?.leads?.[0]?.visitor_name || '—',
    email: conversation?.visitor_email || conversation?.leads?.[0]?.visitor_email || '—',
});

export function buildConversationText(conversation, stats, { includeNotes = true } = {}) {
    const visitor = resolveVisitor(conversation);
    const lines = [];

    lines.push(`HELPKIWI CONVERSATION REPORT — #${conversation.id}`);
    lines.push('='.repeat(60));
    lines.push(`Site:        ${conversation.site?.name || '—'}`);
    lines.push(`Page Title:  ${conversation.page_title || '—'}`);
    lines.push(`Page URL:    ${conversation.page_url || '—'}`);
    lines.push(`Status:      ${conversation.has_unanswered ? 'Unanswered' : 'Answered'}${conversation.has_lead ? ' · Has Lead' : ''}`);
    lines.push(`Created:     ${formatDateTime(conversation.created_at)}`);
    lines.push(`Last Active: ${formatDateTime(conversation.last_message_at || conversation.created_at)}`);
    lines.push('');

    lines.push('VISITOR PROFILE & METRICS');
    lines.push('-'.repeat(60));
    lines.push(`Name:        ${visitor.name}`);
    lines.push(`Email:       ${visitor.email}`);
    lines.push(`Session ID:  ${conversation.visitor_session_id || '—'}`);
    lines.push(`Country:     ${countryName(conversation.country_code)}`);
    lines.push(`Device:      ${deviceLabel(conversation.device_type)} / ${conversation.os_name || 'Unknown'} / ${conversation.browser_name || 'Unknown'}`);
    lines.push(`Language:    ${conversation.language || '—'}`);
    lines.push(`Referrer:    ${conversation.referrer_url || referrerHost(conversation.referrer_url)}`);
    lines.push(`Messages:    ${stats.totalMessages} (${stats.userMessages} visitor, ${stats.aiMessages} AI)`);
    lines.push(`Words:       ${stats.totalWords} (${stats.visitorWords} visitor, ${stats.aiWords} AI)`);
    lines.push(`Tokens Used: ${stats.totalTokens} (${stats.promptTokens} in, ${stats.completionTokens} out)`);
    lines.push(`Duration:    ${stats.durationLabel}`);
    lines.push(`Email Handoff Clicks: ${conversation.handoff_clicks_count || 0}`);
    lines.push('');

    const leads = conversation.leads || [];
    if (leads.length > 0) {
        lines.push(`SUBMITTED LEADS (${leads.length})`);
        lines.push('-'.repeat(60));
        for (const lead of leads) {
            lines.push(`Name:      ${lead.visitor_name || '—'}`);
            lines.push(`Email:     ${lead.visitor_email || '—'}`);
            lines.push(`Submitted: ${formatDateTime(lead.created_at)}`);
            if (lead.message) {
                lines.push(`Message:\n${lead.message}`);
            }
            if (lead.ai_summary) {
                lines.push(`AI Summary:\n${lead.ai_summary}`);
            }
            lines.push('');
        }
    }

    const messages = conversation.messages || [];
    lines.push(`CHAT TRANSCRIPT (${messages.length} messages)`);
    lines.push('-'.repeat(60));
    if (messages.length === 0) {
        lines.push('No messages recorded.');
    } else {
        for (const msg of messages) {
            const speaker = msg.role === 'user' ? 'VISITOR' : 'AI ASSISTANT';
            const meta = [formatDateTime(msg.created_at)];
            if (msg.unanswered) meta.push('UNANSWERED');
            const rated = ratingText(msg.rating);
            if (rated) meta.push(rated);
            lines.push(`[${speaker}] (${meta.join(' · ')})`);
            lines.push(msg.content || '');
            if (Array.isArray(msg.citations) && msg.citations.length > 0) {
                const cites = msg.citations
                    .map((c) => (c?.url ? `${c.title || c.url} (${c.url})` : c?.title || ''))
                    .filter(Boolean);
                if (cites.length > 0) {
                    lines.push(`Sources: ${cites.join(', ')}`);
                }
            }
            lines.push('');
        }
    }

    if (includeNotes) {
        const notes = conversation.notes || [];
        lines.push(`PRIVATE TEAM NOTES (${notes.length})`);
        lines.push('-'.repeat(60));
        if (notes.length === 0) {
            lines.push('No private notes.');
        } else {
            for (const note of notes) {
                lines.push(`[${note.user?.name || 'Owner'} · ${formatDateTime(note.created_at)}]`);
                lines.push(note.body || '');
                lines.push('');
            }
        }
    }

    return lines.join('\n').trim() + '\n';
}

export function buildConversationHtml(conversation, stats, { includeNotes = true } = {}) {
    const visitor = resolveVisitor(conversation);
    const title = `HelpKiwi Conversation #${conversation.id} — ${conversation.site?.name || 'Report'}`;
    const pageHref = safeUrl(conversation.page_url);
    const leads = conversation.leads || [];
    const messages = conversation.messages || [];
    const notes = includeNotes ? (conversation.notes || []) : [];

    const leadsHtml = leads.length
        ? `<section class="card">
            <h2>Submitted Leads (${leads.length})</h2>
            ${leads
                .map(
                    (lead) => `<div class="lead">
                        <div class="lead-head">
                            <strong>${escapeHtml(lead.visitor_name || 'Visitor Lead')}</strong>
                            <span>·</span>
                            <span>${escapeHtml(lead.visitor_email || '—')}</span>
                            <span class="muted">${escapeHtml(formatDateTime(lead.created_at))}</span>
                        </div>
                        ${lead.message ? `<p class="pre">${escapeHtml(lead.message)}</p>` : ''}
                        ${lead.ai_summary ? `<div class="summary"><strong>3-Bullet AI Summary</strong><div class="pre">${escapeHtml(lead.ai_summary)}</div></div>` : ''}
                    </div>`
                )
                .join('')}
        </section>`
        : '';

    const messagesHtml = messages.length
        ? messages
              .map((msg) => {
                  const isUser = msg.role === 'user';
                  const badges = [];
                  if (msg.unanswered) badges.push('<span class="badge warn">Unanswered</span>');
                  if (msg.rating === 1) badges.push('<span class="badge ok">👍 Helpful</span>');
                  if (msg.rating === -1) badges.push('<span class="badge bad">👎 Unhelpful</span>');

                  const citations = Array.isArray(msg.citations) && msg.citations.length
                      ? `<div class="cites">Sources: ${msg.citations
                            .map((c) => {
                                const href = safeUrl(c?.url);
                                const label = escapeHtml(c?.title || c?.url || 'Source');
                                return href
                                    ? `<a href="${escapeHtml(href)}" target="_blank" rel="noopener noreferrer">${label}</a>`
                                    : `<span>${label}</span>`;
                            })
                            .join(' · ')}</div>`
                      : '';

                  return `<div class="msg ${isUser ? 'msg-user' : 'msg-ai'}">
                      <div class="msg-meta">
                          <strong>${isUser ? 'Visitor' : 'AI Assistant'}</strong>
                          <span>${escapeHtml(formatDateTime(msg.created_at))}</span>
                          ${badges.join(' ')}
                      </div>
                      <div class="pre">${escapeHtml(msg.content || '')}</div>
                      ${citations}
                  </div>`;
              })
              .join('')
        : '<p class="muted">No messages recorded.</p>';

    const notesHtml = includeNotes
        ? `<section class="card">
            <h2>Private Team Notes (${notes.length})</h2>
            ${
                notes.length
                    ? notes
                          .map(
                              (note) => `<div class="note">
                                  <div class="msg-meta">
                                      <strong>${escapeHtml(note.user?.name || 'Owner')}</strong>
                                      <span>${escapeHtml(formatDateTime(note.created_at))}</span>
                                  </div>
                                  <div class="pre">${escapeHtml(note.body || '')}</div>
                              </div>`
                          )
                          .join('')
                    : '<p class="muted">No private notes.</p>'
            }
        </section>`
        : '';

    return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>${escapeHtml(title)}</title>
<style>
  body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:24px;line-height:1.5}
  .wrap{max-width:860px;margin:0 auto}
  header{background:#0f172a;color:#fff;padding:20px 24px;border-radius:14px;margin-bottom:20px}
  header h1{margin:0 0 6px;font-size:18px}
  header .sub{font-size:13px;color:#cbd5e1;word-break:break-all}
  header a{color:#9be02d}
  .card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px 20px;margin-bottom:16px}
  h2{margin:0 0 12px;font-size:13px;text-transform:uppercase;letter-spacing:.05em;color:#475569}
  .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;font-size:13px}
  .k{font-size:11px;color:#64748b;display:block}
  .v{font-weight:600;color:#0f172a}
  .msg{border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin-bottom:10px}
  .msg-user{background:#f0fdf4;border-color:#bbf7d0}
  .msg-ai{background:#f8fafc}
  .msg-meta{font-size:12px;color:#64748b;margin-bottom:6px;display:flex;flex-wrap:wrap;gap:8px;align-items:center}
  .msg-meta strong{color:#0f172a}
  .pre{white-space:pre-wrap;word-break:break-word;font-size:14px}
  .cites{margin-top:8px;font-size:12px;color:#475569}
  .cites a{color:#15803d}
  .badge{display:inline-block;padding:1px 7px;border-radius:999px;font-size:11px;font-weight:600}
  .badge.warn{background:#fef3c7;color:#92400e}
  .badge.ok{background:#dcfce7;color:#166534}
  .badge.bad{background:#ffe4e6;color:#9f1239}
  .lead{background:#ecfdf5;border:1px solid #a7f3d0;border-radius:10px;padding:12px 14px;margin-bottom:10px}
  .lead-head{display:flex;flex-wrap:wrap;gap:8px;font-size:13px;margin-bottom:6px}
  .summary{background:#fff;border:1px solid #d1fae5;border-radius:8px;padding:10px;margin-top:8px;font-size:13px}
  .note{background:#faf5ff;border:1px solid #e9d5ff;border-radius:10px;padding:12px 14px;margin-bottom:10px}
  .muted{color:#64748b;font-size:13px}
  footer{margin-top:24px;padding-top:16px;border-top:1px solid #e2e8f0;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;font-size:12px;color:#64748b}
  .brand{display:inline-flex;align-items:center;gap:6px;text-decoration:none;color:#334155;font-weight:600}
  .brand:hover{color:#0f172a}
  .brand .kiwi{color:#6DBB1A}
  @media print{body{background:#fff;padding:0}.card{break-inside:avoid}}
</style>
</head>
<body>
<div class="wrap">
  <header>
    <h1>${escapeHtml(conversation.page_title || `Conversation #${conversation.id}`)}</h1>
    <div class="sub">
      Site: <strong>${escapeHtml(conversation.site?.name || '—')}</strong> ·
      Status: <strong>${conversation.has_unanswered ? 'Unanswered' : 'Answered'}</strong>
      ${pageHref ? ` · <a href="${escapeHtml(pageHref)}" target="_blank" rel="noopener noreferrer">${escapeHtml(pageHref)}</a>` : ''}
    </div>
  </header>

  <section class="card">
    <h2>Details &amp; Visitor Profile</h2>
    <div class="grid">
      <div><span class="k">Visitor Name</span><span class="v">${escapeHtml(visitor.name)}</span></div>
      <div><span class="k">Visitor Email</span><span class="v">${escapeHtml(visitor.email)}</span></div>
      <div><span class="k">Country</span><span class="v">${escapeHtml(countryName(conversation.country_code))}</span></div>
      <div><span class="k">Device / OS / Browser</span><span class="v">${escapeHtml(`${deviceLabel(conversation.device_type)} · ${conversation.os_name || 'Unknown'} · ${conversation.browser_name || 'Unknown'}`)}</span></div>
      <div><span class="k">Language</span><span class="v">${escapeHtml(conversation.language || '—')}</span></div>
      <div><span class="k">Referrer</span><span class="v">${escapeHtml(referrerHost(conversation.referrer_url))}</span></div>
      <div><span class="k">Messages / Words</span><span class="v">${escapeHtml(`${stats.totalMessages} msgs · ${stats.totalWords} words`)}</span></div>
      <div><span class="k">Tokens Used</span><span class="v">${escapeHtml(`${stats.totalTokens.toLocaleString()} (${stats.promptTokens.toLocaleString()} in / ${stats.completionTokens.toLocaleString()} out)`)}</span></div>
      <div><span class="k">Duration</span><span class="v">${escapeHtml(stats.durationLabel)}</span></div>
      <div><span class="k">Email Handoff Clicks</span><span class="v">${escapeHtml(String(conversation.handoff_clicks_count || 0))}</span></div>
      <div><span class="k">Created</span><span class="v">${escapeHtml(formatDateTime(conversation.created_at))}</span></div>
      <div><span class="k">Last Active</span><span class="v">${escapeHtml(formatDateTime(conversation.last_message_at || conversation.created_at))}</span></div>
    </div>
  </section>

  ${leadsHtml}

  <section class="card">
    <h2>Chat Transcript (${messages.length})</h2>
    ${messagesHtml}
  </section>

  ${notesHtml}

  <footer>
    <a class="brand" href="https://helpkiwi.com" target="_blank" rel="noopener noreferrer">
      <svg width="18" height="18" viewBox="0 0 32 32" fill="none" aria-hidden="true">
        <circle cx="16" cy="16" r="14" fill="#6DBB1A"/>
        <circle cx="16" cy="16" r="10.5" fill="#9BE02D"/>
        <circle cx="16" cy="16" r="4.5" fill="#F8FAFC"/>
        <circle cx="16" cy="9.2" r="1.1" fill="#0F172A"/>
        <circle cx="20.8" cy="11.2" r="1.1" fill="#0F172A"/>
        <circle cx="22.8" cy="16" r="1.1" fill="#0F172A"/>
        <circle cx="20.8" cy="20.8" r="1.1" fill="#0F172A"/>
        <circle cx="16" cy="22.8" r="1.1" fill="#0F172A"/>
        <circle cx="11.2" cy="20.8" r="1.1" fill="#0F172A"/>
        <circle cx="9.2" cy="16" r="1.1" fill="#0F172A"/>
        <circle cx="11.2" cy="11.2" r="1.1" fill="#0F172A"/>
      </svg>
      <span>Exported from Help<span class="kiwi">Kiwi</span> AI · helpkiwi.com</span>
    </a>
    <span>Conversation #${escapeHtml(String(conversation.id))} · Exported ${escapeHtml(formatDateTime(new Date().toISOString()))}</span>
  </footer>
</div>
</body>
</html>`;
}

export function buildConversationJson(conversation, stats, { includeNotes = true } = {}) {
    const payload = {
        exported_at: new Date().toISOString(),
        conversation: {
            id: conversation.id,
            site: conversation.site ? { id: conversation.site.id, name: conversation.site.name, primary_url: conversation.site.primary_url } : null,
            page_title: conversation.page_title,
            page_url: conversation.page_url,
            status: conversation.has_unanswered ? 'unanswered' : 'answered',
            has_lead: Boolean(conversation.has_lead),
            handoff_clicks_count: Number(conversation.handoff_clicks_count || 0),
            last_handoff_click_at: conversation.last_handoff_click_at,
            created_at: conversation.created_at,
            last_message_at: conversation.last_message_at,
            visitor: {
                session_id: conversation.visitor_session_id,
                name: conversation.visitor_name,
                email: conversation.visitor_email,
                country_code: conversation.country_code,
                device_type: conversation.device_type,
                os_name: conversation.os_name,
                browser_name: conversation.browser_name,
                language: conversation.language,
                referrer_url: conversation.referrer_url,
            },
            metrics: stats,
            leads: conversation.leads || [],
            messages: conversation.messages || [],
        },
    };

    if (includeNotes) {
        payload.conversation.notes = conversation.notes || [];
    }

    return JSON.stringify(payload, null, 2) + '\n';
}

export function downloadConversationFile(conversation, stats, format, { includeNotes = true } = {}) {
    let content = '';
    let mime = 'text/plain;charset=utf-8';
    let ext = 'txt';

    if (format === 'html') {
        content = buildConversationHtml(conversation, stats, { includeNotes });
        mime = 'text/html;charset=utf-8';
        ext = 'html';
    } else if (format === 'json') {
        content = buildConversationJson(conversation, stats, { includeNotes });
        mime = 'application/json;charset=utf-8';
        ext = 'json';
    } else {
        content = buildConversationText(conversation, stats, { includeNotes });
    }

    const blob = new Blob([content], { type: mime });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `helpkiwi-conversation-${conversation.id}.${ext}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}
