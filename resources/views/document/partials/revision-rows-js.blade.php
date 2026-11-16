{{--
    Shared by the System Procedures, Support Documents and Forms lists. The section endpoints
    return each document's Active revision ("current"), then any newer revision either as its
    own row for the people working on it ("revision") or, for everyone else, as a notice
    with no link to the draft ("notice"). See App\Support\DocumentRevisions::listRows().
--}}
<script>
    function revisionNoticeRow(details) {
        const updated = details.updated ? ` · updated ${details.updated}` : '';

        return `
            <tr class="bg-amber-50/70">
                <td colspan="6" class="px-4 py-2 text-[9pt] text-amber-800">
                    <i class="fa-solid fa-code-branch mr-1"></i>
                    <span class="font-semibold">${details.revision_notice}</span>${updated}.
                    The revision above stays in force until the new one is issued.
                </td>
            </tr>`;
    }

    function revisionTag(details) {
        if (details.kind !== 'revision') {
            return '';
        }
        const updated = details.updated ? ` · updated ${details.updated}` : '';

        return `<span class="mt-1 inline-flex items-center gap-1 text-[9pt] font-semibold text-amber-700">
                    <i class="fa-solid fa-code-branch"></i>${details.revision_notice}${updated}
                </span>`;
    }

    function revisionRowClass(details) {
        return details.kind === 'revision' ? 'bg-amber-50/40' : '';
    }
</script>
