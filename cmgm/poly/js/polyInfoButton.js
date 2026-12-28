// Refresh poly form for delete cell.
window.refreshPolyFromIframe = function () {
  const submitBtn = document.getElementById("submitButton");
  if (submitBtn) {
    submitBtn.click();
  } else {
    console.error("Could not find #submitButton on parent page.");
  }
};

function formatCellInfo(data, useFullCellId = false) {
  const plmns = Object.keys(data || {});
  const result = [];

  let eNBCount = 0;
  for (const plmn of plmns) {
    eNBCount += Object.keys(data[plmn] || {}).length;
  }
  const multipleENBs = eNBCount > 1;

  for (const plmn of plmns) {
    const eNBs = data[plmn] || {};

    for (const eNB in eNBs) {
      const cells = eNBs[eNB] || {};

      for (const cellId in cells) {
        const cell = cells[cellId];
        const provider = String(cell.provider ?? "");
        const providerClean = provider.replaceAll("Cache - ", "");
        const providerIsCached = providerClean !== provider;
        const providerIsExactLocation = cell.is_exact_location === true;

        const gcid = cell.cellId ?? "";
        const reach = cell.reach ?? "";
        const score = cell.score ?? "";

        const dateAndTime = cell.date ? new Date(cell.date) : null;
        const hasValidDate = dateAndTime && !Number.isNaN(dateAndTime.getTime());
        const date = hasValidDate ? dateAndTime.toLocaleDateString() : "";
        const time = hasValidDate ? dateAndTime.toLocaleTimeString() : "";

        const tacLabel = cell?.tac ? `${cell.tac}` : "";
        const providerNotCachedSymbol =
          provider && !providerIsCached
            ? '<span style="vertical-align: super; font-size: small;">†</span>'
            : "";
        const scoreOrExactLocationLabel = providerIsExactLocation
          ? '<span style="font-size: small;">★</span>'
          : score;
        const reachLabel = providerIsExactLocation ? "" : reach;
        const id = useFullCellId ? gcid : cellId;
        const idContent = multipleENBs ? `${eNB}-${id}` : `${id}`;

        const label = `<tr>
            <td class="cell-label">${idContent}</td>
            <td>${providerClean}</td>
            <td>${tacLabel}</td>
            <td title="${time}">${date}${providerNotCachedSymbol}</td>
            <td>${reachLabel}</td>
            <td>${scoreOrExactLocationLabel}</td>
            <td><a href="#" onclick="deleteCell('${eNB}', '${cell.rat}', '${plmn}', '${cellId}'); return false;">🗑️</a></td>
        </tr>`;
        result.push(label);
      }
    }
  }

  return result;
}

function renderPolyInfoTable(contentEl, data, useFullCellId = false) {
  const plmns = Object.keys(data || {});
  let eNBCount = 0;
  for (const plmn of plmns) {
    eNBCount += Object.keys(data[plmn] || {}).length;
  }
  const idLabel = eNBCount > 1 ? "eNBs" : "Cells";
  const rows = formatCellInfo(data, useFullCellId);

  contentEl.innerHTML = `<table><thead><tr><th>${idLabel}</th><th>Provider</th><th>TAC</th><th>Date</th><th>Reach</th><th>Score</th><th>Delete</th></tr></thead><tbody>${rows.join("")}</tbody></table>`;
}

/**
 * Bind button toggle + UFCID click-toggle once per button/content pair.
 * Returns a controller with setData(data) and clear().
 */
function bindPolyInfoPopup(button, content, rootDoc = document, { useFixedPosition = false } = {}) {
  const state = {
    data: null,
    useFullCellId: false
  };

  if (!button.dataset.polyInfoBound) {
    button.dataset.polyInfoBound = "1";

    button.addEventListener("click", (e) => {
      e.preventDefault();
      e.stopPropagation();
      if (!state.data) return;

      const rect = button.getBoundingClientRect();
      if (useFixedPosition) {
        content.style.position = "fixed";
        content.style.left = `${rect.left}px`;
        content.style.top = `${rect.bottom}px`;
      } else {
        content.style.left = `${rect.left + window.scrollX}px`;
        content.style.top = `${rect.bottom + window.scrollY}px`;
      }

      content.classList.toggle("show");
    });

    content.addEventListener("click", (e) => {
      e.stopPropagation();
      if (!state.data || !e.target.classList.contains("cell-label")) return;

      state.useFullCellId = !state.useFullCellId;
      renderPolyInfoTable(content, state.data, state.useFullCellId);
    });

    rootDoc.addEventListener("click", (e) => {
      if (!button.contains(e.target) && !content.contains(e.target)) {
        content.classList.remove("show");
      }
    });
  }

  return {
    state,
    setData(newData, { resetFullCellId = true } = {}) {
      state.data = newData;
      if (resetFullCellId) state.useFullCellId = false;
      renderPolyInfoTable(content, state.data, state.useFullCellId);
    },
    clear() {
      state.data = null;
      content.classList.remove("show");
      content.innerHTML = "";
    }
  };
}

// Keep reference so repeated calls on index.php reuse the same state/listeners
let iframePolyInfoController = null;

async function addInfoData(iframe, returnData, redraw = false) {
  if (window.latestData) {
    returnData = window.latestData;
    console.log("Newer data found, using that instead!");
  }

  if (returnData == null) {
    console.log("Return data had nothing, likely wasn't called with poly");
    return;
  }

  const data = JSON.parse(atob(returnData));

  let content = iframe?.contentDocument?.querySelector("#polyInfoButton_content");
  let tries = 0;
  while (content === null && tries < 250) {
    await new Promise((r) => setTimeout(r, 50));
    content = iframe?.contentDocument?.querySelector("#polyInfoButton_content");
    tries++;
  }

  const button = iframe?.contentDocument?.querySelector("#polyInfoButton");
  if (!button || !content) {
    console.log("Poly info button not enabled or not working, skip adding");
    return;
  }

  if (!iframePolyInfoController || iframePolyInfoController.button !== button) {
    const ctrl = bindPolyInfoPopup(button, content, iframe.contentDocument);
    iframePolyInfoController = { ...ctrl, button };
  }

  iframePolyInfoController.setData(data);
}