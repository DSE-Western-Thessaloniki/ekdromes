interface ExcursionRow {
  id: number;
  index: number;
  isDraft: boolean;
  status: string;
  school?: { id: number; displayname: string } | null;
  ar_prot_sxoleiou?: string | null;
  eidos_ekdromis?: string | null;
  notes?: string | null;
  submit_datetime?: string | null;
  a_arithmos?: number | string | null;
  hmera_ekdromis_anaxorisis?: string | null;
  paratiriseis?: string | null;
  ar_prot?: string | null;
}

interface SearchResponse {
  data: ExcursionRow[];
  pagination: {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
  };
}

interface ListColumn {
  key: string;
  label: string;
  sortKey?: string;
  value: (row: ExcursionRow) => string;
  render?: (row: ExcursionRow) => Node;
}

interface ListConfig {
  columns: ListColumn[];
  sorts: Array<{ value: string; label: string }>;
  title: (row: ExcursionRow) => string;
  actions: (row: ExcursionRow) => HTMLElement;
}

interface ListState {
  page: number;
  perPage: number;
  search: string;
  sort: string;
  direction: "asc" | "desc";
  controller?: AbortController;
}

const csrfToken =
  document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ??
  "";

function text(value: unknown): string {
  return value === null || value === undefined || value === ""
    ? "-"
    : String(value);
}

function icon(className: string): HTMLElement {
  const element = document.createElement("i");
  element.className = className;
  element.setAttribute("aria-hidden", "true");

  return element;
}

function iconLink(
  url: string,
  label: string,
  iconClass: string,
): HTMLAnchorElement {
  const link = document.createElement("a");
  link.href = url;
  link.className =
    "inline-flex size-10 items-center justify-center rounded border border-gray-300 bg-white text-brand hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand";
  link.title = label;
  link.setAttribute("aria-label", label);
  link.append(icon(iconClass));

  return link;
}

function hiddenInput(name: string, value: string): HTMLInputElement {
  const input = document.createElement("input");
  input.type = "hidden";
  input.name = name;
  input.value = value;

  return input;
}

function deleteForm(
  id: number,
  label: string,
  confirmMessage?: string,
): HTMLFormElement {
  const form = document.createElement("form");
  form.method = "POST";
  form.action = route("excursion.destroy", id);
  form.append(
    hiddenInput("_token", csrfToken),
    hiddenInput("_method", "DELETE"),
  );

  if (confirmMessage) {
    form.addEventListener("submit", (event) => {
      if (!window.confirm(confirmMessage)) {
        event.preventDefault();
      }
    });
  }

  const button = document.createElement("button");
  button.type = "submit";
  button.className =
    "inline-flex size-10 items-center justify-center rounded border border-red-200 bg-white text-red-700 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700";
  button.title = label;
  button.setAttribute("aria-label", label);
  button.append(icon("fa-solid fa-trash"));
  form.append(button);

  return form;
}

function statusBadge(row: ExcursionRow, schoolView = false): HTMLElement {
  const badge = document.createElement("span");
  badge.className =
    "inline-flex max-w-full rounded border px-2.5 py-1 text-xs font-semibold";

  if (row.status === "ΥΠΟΒΛΗΘΗΚΕ") {
    badge.classList.add("border-green-200", "bg-green-50", "text-green-800");
    badge.textContent = `Υποβλήθηκε${row.ar_prot ? ` (${row.ar_prot})` : ""}`;
  } else if (row.isDraft) {
    badge.classList.add("border-amber-200", "bg-amber-50", "text-amber-800");
    badge.textContent = schoolView ? "Προσωρινή" : "ΠΡΟΣΧΕΔΙΟ";
  } else {
    badge.classList.add("border-gray-200", "bg-gray-100", "text-gray-700");
    badge.textContent = text(row.status);
  }

  return badge;
}

function createSchoolSelection(row: ExcursionRow): Node {
  if (!row.school) {
    return document.createTextNode("-");
  }

  const form = document.createElement("form");
  form.method = "POST";
  form.action = route("admin.select-school");
  form.className = "inline";
  form.append(
    hiddenInput("_token", csrfToken),
    hiddenInput("school_id", String(row.school.id)),
  );

  const button = document.createElement("button");
  button.type = "submit";
  button.className =
    "text-left font-medium text-brand hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand";
  button.textContent = row.school.displayname;
  form.append(button);

  return form;
}

function adminActions(row: ExcursionRow): HTMLElement {
  const actions = document.createElement("div");
  actions.className = "flex flex-wrap items-center gap-2";
  actions.append(
    iconLink(route("excursion.edit", row.id), "Προβολή", "fa-solid fa-eye"),
  );

  if (row.isDraft) {
    actions.append(deleteForm(row.id, "Ακύρωση ή διαγραφή εκδρομής"));
  }

  return actions;
}

function schoolActions(row: ExcursionRow): HTMLElement {
  const actions = document.createElement("div");
  actions.className = "flex flex-wrap items-center gap-2";
  actions.append(
    iconLink(
      route("excursion.edit", row.id),
      "Επεξεργασία",
      "fa-solid fa-pen-to-square",
    ),
  );
  actions.append(
    iconLink(
      route("excursion.files", row.id),
      "Αρχεία",
      "fa-solid fa-folder-open",
    ),
  );

  if (row.isDraft) {
    actions.append(deleteForm(row.id, "Διαγραφή εκδρομής", "Είστε σίγουρος;"));
  }

  return actions;
}

const adminConfig: ListConfig = {
  title: (row) => text(row.eidos_ekdromis),
  actions: adminActions,
  sorts: [
    { value: "index", label: "Αριθμός" },
    { value: "school", label: "Σχολείο" },
    { value: "protocol", label: "Αρ. πρωτοκόλλου" },
    { value: "type", label: "Είδος εκδρομής" },
    { value: "status", label: "Κατάσταση" },
    { value: "notes", label: "Παρατηρήσεις" },
    { value: "submitted", label: "Ημερομηνία υποβολής" },
  ],
  columns: [
    {
      key: "index",
      label: "αα",
      sortKey: "index",
      value: (row) => text(row.index),
    },
    {
      key: "school",
      label: "Σχολείο",
      sortKey: "school",
      value: (row) => text(row.school?.displayname),
      render: createSchoolSelection,
    },
    {
      key: "protocol",
      label: "Αρ. Πρωτ.",
      sortKey: "protocol",
      value: (row) => text(row.ar_prot_sxoleiou),
    },
    {
      key: "type",
      label: "Είδος εκδρομής",
      sortKey: "type",
      value: (row) => text(row.eidos_ekdromis),
    },
    {
      key: "status",
      label: "Κατάσταση",
      sortKey: "status",
      value: (row) => text(row.status),
      render: (row) => statusBadge(row),
    },
    {
      key: "notes",
      label: "Παρατηρήσεις",
      sortKey: "notes",
      value: (row) => text(row.notes),
    },
    {
      key: "submitted",
      label: "Ημερομηνία υποβολής",
      sortKey: "submitted",
      value: (row) => text(row.submit_datetime),
    },
  ],
};

const schoolConfig: ListConfig = {
  title: (row) => text(row.eidos_ekdromis),
  actions: schoolActions,
  sorts: [
    { value: "index", label: "Αριθμός" },
    { value: "type", label: "Είδος εκδρομής" },
    { value: "number", label: "αα είδους" },
    { value: "date", label: "Ημερομηνία εκδρομής" },
    { value: "notes", label: "Παρατηρήσεις" },
    { value: "submitted", label: "Ημερομηνία υποβολής" },
    { value: "status", label: "Κατάσταση" },
  ],
  columns: [
    {
      key: "index",
      label: "αα",
      sortKey: "index",
      value: (row) => text(row.index),
    },
    {
      key: "type",
      label: "Είδος εκδρομής",
      sortKey: "type",
      value: (row) => text(row.eidos_ekdromis),
    },
    {
      key: "number",
      label: "αα είδους",
      sortKey: "number",
      value: (row) => text(row.a_arithmos),
    },
    {
      key: "date",
      label: "Ημ. εκδρομής",
      sortKey: "date",
      value: (row) => text(row.hmera_ekdromis_anaxorisis),
    },
    {
      key: "notes",
      label: "Παρατηρήσεις",
      sortKey: "notes",
      value: (row) => text(row.paratiriseis),
    },
    {
      key: "submitted",
      label: "Ημ. υποβολής ή αποθήκευσης",
      sortKey: "submitted",
      value: (row) => text(row.submit_datetime),
    },
    {
      key: "status",
      label: "Κατάσταση",
      sortKey: "status",
      value: (row) => text(row.status),
      render: (row) => statusBadge(row, true),
    },
  ],
};

function renderTableHead(
  head: HTMLTableRowElement,
  config: ListConfig,
  state: ListState,
): void {
  head.replaceChildren();

  for (const column of config.columns) {
    const header = document.createElement("th");
    header.scope = "col";

    if (column.sortKey) {
      const button = document.createElement("button");
      button.type = "button";
      button.dataset.sortKey = column.sortKey;
      button.className =
        "inline-flex items-center gap-2 text-left font-semibold text-gray-700 hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand";
      button.setAttribute("aria-label", `Ταξινόμηση κατά ${column.label}`);
      const label = document.createElement("span");
      label.textContent = column.label;
      const indicator = document.createElement("span");
      indicator.dataset.sortIndicator = "";
      indicator.setAttribute("aria-hidden", "true");
      button.append(label, indicator);
      header.append(button);
    } else {
      header.textContent = column.label;
    }

    head.append(header);
  }

  const actionsHeader = document.createElement("th");
  actionsHeader.scope = "col";
  actionsHeader.textContent = "Ενέργειες";
  head.append(actionsHeader);
  updateSortIndicators(head, state);
}

function updateSortIndicators(
  head: HTMLTableRowElement,
  state: ListState,
): void {
  head
    .querySelectorAll<HTMLButtonElement>("[data-sort-key]")
    .forEach((button) => {
      const isActive = button.dataset.sortKey === state.sort;
      const header = button.closest("th");
      header?.setAttribute(
        "aria-sort",
        isActive
          ? state.direction === "asc"
            ? "ascending"
            : "descending"
          : "none",
      );
      const indicator = button.querySelector<HTMLElement>(
        "[data-sort-indicator]",
      );
      if (indicator) {
        indicator.textContent = isActive
          ? state.direction === "asc"
            ? "↑"
            : "↓"
          : "↕";
      }
    });
}

function renderPageNumbers(
  container: HTMLElement,
  currentPage: number,
  lastPage: number,
): void {
  container.replaceChildren();
  const windowSize = 5;
  let firstVisiblePage = Math.max(1, currentPage - Math.floor(windowSize / 2));
  let lastVisiblePage = Math.min(lastPage, firstVisiblePage + windowSize - 1);
  firstVisiblePage = Math.max(1, lastVisiblePage - windowSize + 1);

  const addPageButton = (page: number): void => {
    const button = document.createElement("button");
    button.type = "button";
    button.dataset.pageNumber = String(page);
    button.className =
      page === currentPage
        ? "grid size-10 place-items-center rounded border border-brand bg-brand text-sm font-semibold text-white"
        : "grid size-10 place-items-center rounded border border-gray-300 bg-white text-sm text-gray-700 hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand";
    button.textContent = String(page);
    button.setAttribute("aria-label", `Σελίδα ${page}`);

    if (page === currentPage) {
      button.setAttribute("aria-current", "page");
    }

    container.append(button);
  };

  const addEllipsis = (): void => {
    const ellipsis = document.createElement("span");
    ellipsis.className = "px-1 text-sm text-gray-500";
    ellipsis.textContent = "…";
    ellipsis.setAttribute("aria-hidden", "true");
    container.append(ellipsis);
  };

  if (firstVisiblePage > 1) {
    addPageButton(1);
    addEllipsis();
  }

  for (let page = firstVisiblePage; page <= lastVisiblePage; page += 1) {
    addPageButton(page);
  }

  if (lastVisiblePage < lastPage) {
    addEllipsis();
    addPageButton(lastPage);
  }
}

function renderRows(
  rows: ExcursionRow[],
  cards: HTMLElement,
  tableBody: HTMLTableSectionElement,
  config: ListConfig,
): void {
  cards.replaceChildren();
  tableBody.replaceChildren();

  for (const row of rows) {
    const card = document.createElement("article");
    card.className =
      "overflow-hidden rounded-md border border-gray-200 bg-white";

    const cardHeader = document.createElement("div");
    cardHeader.className =
      "flex items-start justify-between gap-3 border-b border-gray-100 px-4 py-3";
    const heading = document.createElement("h3");
    heading.className = "min-w-0 break-words font-semibold text-gray-900";
    heading.textContent = config.title(row);
    const badge = statusBadge(row, config === schoolConfig);
    cardHeader.append(heading, badge);

    const details = document.createElement("dl");
    details.className = "divide-y divide-gray-100 px-4";
    for (const column of config.columns) {
      if (column.key === "status") {
        continue;
      }

      const item = document.createElement("div");
      item.className =
        "grid grid-cols-[minmax(7rem,0.38fr)_minmax(0,1fr)] gap-3 py-3";
      const label = document.createElement("dt");
      label.className = "text-xs font-semibold text-gray-500";
      label.textContent = column.label;
      const value = document.createElement("dd");
      value.className = "min-w-0 break-words text-sm text-gray-800";
      if (column.render) {
        value.append(column.render(row));
      } else {
        value.textContent = column.value(row);
      }
      item.append(label, value);
      details.append(item);
    }

    const actions = document.createElement("div");
    actions.className = "border-t border-gray-100 px-4 py-3";
    actions.append(config.actions(row));
    card.append(cardHeader, details, actions);
    cards.append(card);

    const tableRow = document.createElement("tr");
    for (const column of config.columns) {
      const cell = document.createElement("td");
      if (column.render) {
        cell.append(column.render(row));
      } else {
        cell.textContent = column.value(row);
      }
      tableRow.append(cell);
    }
    const actionsCell = document.createElement("td");
    actionsCell.append(config.actions(row));
    tableRow.append(actionsCell);
    tableBody.append(tableRow);
  }
}

function initializeList(root: HTMLElement): void {
  const url = root.dataset.url;
  const config = root.dataset.role === "admin" ? adminConfig : schoolConfig;
  const searchInput = root.querySelector<HTMLInputElement>("[data-search]");
  const sortSelect = root.querySelector<HTMLSelectElement>("[data-sort]");
  const directionSelect =
    root.querySelector<HTMLSelectElement>("[data-direction]");
  const pageSizeSelect =
    root.querySelector<HTMLSelectElement>("[data-page-size]");
  const cards = root.querySelector<HTMLElement>("[data-cards]");
  const tableHead =
    root.querySelector<HTMLTableRowElement>("[data-table-head]");
  const tableBody =
    root.querySelector<HTMLTableSectionElement>("[data-table-body]");
  const status = root.querySelector<HTMLElement>("[data-list-status]");
  const summary = root.querySelector<HTMLElement>("[data-page-summary]");
  const firstButton =
    root.querySelector<HTMLButtonElement>("[data-page-first]");
  const previousButton = root.querySelector<HTMLButtonElement>(
    "[data-page-previous]",
  );
  const nextButton = root.querySelector<HTMLButtonElement>("[data-page-next]");
  const lastButton = root.querySelector<HTMLButtonElement>("[data-page-last]");
  const pageNumbers = root.querySelector<HTMLElement>("[data-page-numbers]");

  if (
    !url ||
    !searchInput ||
    !sortSelect ||
    !directionSelect ||
    !pageSizeSelect ||
    !cards ||
    !tableHead ||
    !tableBody ||
    !status ||
    !summary ||
    !firstButton ||
    !previousButton ||
    !nextButton ||
    !lastButton ||
    !pageNumbers
  ) {
    return;
  }

  const state: ListState = {
    page: 1,
    perPage: 10,
    search: "",
    sort: "index",
    direction: "desc",
  };
  let searchTimer = 0;
  let lastPage = 1;

  const updateControls = (pagination: SearchResponse["pagination"]): void => {
    lastPage = pagination.last_page;
    firstButton.disabled = state.page <= 1;
    previousButton.disabled = state.page <= 1;
    nextButton.disabled = state.page >= pagination.last_page;
    lastButton.disabled = state.page >= pagination.last_page;
    const start =
      pagination.total === 0
        ? 0
        : (pagination.current_page - 1) * pagination.per_page + 1;
    const end = Math.min(
      pagination.current_page * pagination.per_page,
      pagination.total,
    );
    summary.textContent = `${start}-${end} / ${pagination.total}`;
    sortSelect.value = state.sort;
    directionSelect.value = state.direction;
    pageSizeSelect.value = String(state.perPage);
    updateSortIndicators(tableHead, state);
    renderPageNumbers(
      pageNumbers,
      pagination.current_page,
      pagination.last_page,
    );
  };

  const setStatus = (message: string, retry = false): void => {
    status.replaceChildren();
    status.hidden = !message;
    if (!message) {
      return;
    }

    const label = document.createElement("span");
    label.textContent = message;
    status.append(label);
    if (retry) {
      const button = document.createElement("button");
      button.type = "button";
      button.className =
        "ml-3 font-medium text-brand underline underline-offset-2";
      button.textContent = "Δοκιμή ξανά";
      button.addEventListener("click", () => void load());
      status.append(button);
    }
  };

  const load = async (): Promise<void> => {
    state.controller?.abort();
    state.controller = new AbortController();
    root.setAttribute("aria-busy", "true");
    setStatus("Φόρτωση εκδρομών...");

    try {
      const response = await fetch(url, {
        method: "POST",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": csrfToken,
          "X-Requested-With": "XMLHttpRequest",
        },
        body: JSON.stringify({
          page: state.page,
          per_page: state.perPage,
          search: state.search,
          sort: state.sort,
          direction: state.direction,
        }),
        signal: state.controller.signal,
      });

      if (!response.ok) {
        throw new Error(`Search request failed: ${response.status}`);
      }

      const result = (await response.json()) as SearchResponse;
      renderRows(result.data, cards, tableBody, config);
      updateControls(result.pagination);
      setStatus(result.data.length === 0 ? "Δεν βρέθηκαν εκδρομές." : "");
    } catch (error) {
      if (error instanceof DOMException && error.name === "AbortError") {
        return;
      }

      setStatus("Δεν ήταν δυνατή η φόρτωση των εκδρομών.", true);
    } finally {
      if (!state.controller?.signal.aborted) {
        root.setAttribute("aria-busy", "false");
      }
    }
  };

  renderTableHead(tableHead, config, state);
  sortSelect.replaceChildren(
    ...config.sorts.map((sort) => {
      const option = document.createElement("option");
      option.value = sort.value;
      option.textContent = sort.label;
      return option;
    }),
  );

  searchInput.addEventListener("input", () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => {
      state.search = searchInput.value.trim();
      state.page = 1;
      void load();
    }, 250);
  });

  sortSelect.addEventListener("change", () => {
    state.sort = sortSelect.value;
    state.page = 1;
    void load();
  });

  directionSelect.addEventListener("change", () => {
    state.direction = directionSelect.value === "asc" ? "asc" : "desc";
    state.page = 1;
    void load();
  });

  pageSizeSelect.addEventListener("change", () => {
    state.perPage = Number(pageSizeSelect.value);
    state.page = 1;
    void load();
  });

  tableHead.addEventListener("click", (event) => {
    const button = (event.target as HTMLElement).closest<HTMLButtonElement>(
      "[data-sort-key]",
    );
    if (!button?.dataset.sortKey) {
      return;
    }

    if (state.sort === button.dataset.sortKey) {
      state.direction = state.direction === "asc" ? "desc" : "asc";
    } else {
      state.sort = button.dataset.sortKey;
      state.direction = "asc";
    }
    state.page = 1;
    void load();
  });

  firstButton.addEventListener("click", () => {
    state.page = 1;
    void load();
  });
  previousButton.addEventListener("click", () => {
    state.page = Math.max(1, state.page - 1);
    void load();
  });
  nextButton.addEventListener("click", () => {
    state.page += 1;
    void load();
  });
  lastButton.addEventListener("click", () => {
    state.page = lastPage;
    void load();
  });
  pageNumbers.addEventListener("click", (event) => {
    const button = (event.target as HTMLElement).closest<HTMLButtonElement>(
      "[data-page-number]",
    );
    const page = Number(button?.dataset.pageNumber);

    if (!button || !Number.isInteger(page) || page < 1 || page > lastPage) {
      return;
    }

    state.page = page;
    void load();
  });

  void load();
}

export function initExcursionLists(): void {
  document
    .querySelectorAll<HTMLElement>("[data-excursion-list]")
    .forEach(initializeList);
}
