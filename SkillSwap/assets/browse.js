const filters = document.getElementById("browseFilters");
const results = document.getElementById("results");
let pendingSearch;
let request;

async function searchListings() {
    clearTimeout(pendingSearch);
    request?.abort();
    const active = new AbortController();
    request = active;

    const query = new URLSearchParams(new FormData(filters));
    query.set("api", "browse");
    results.setAttribute("aria-busy", "true");

    try {
        const response = await fetch("index.php?" + query, { signal: active.signal });
        if (!response.ok) throw new Error("Search failed.");
        const html = await response.text();
        if (!active.signal.aborted) results.innerHTML = html;
    } catch (error) {
        if (!active.signal.aborted) results.textContent = "Could not load skills. Try searching again.";
    } finally {
        if (request === active) results.setAttribute("aria-busy", "false");
    }
}

filters.elements.search.addEventListener("input", () => {
    clearTimeout(pendingSearch);
    request?.abort();
    pendingSearch = setTimeout(searchListings, 200);
});
filters.addEventListener("change", event => {
    if (event.target.name !== "search") searchListings();
});
filters.addEventListener("submit", event => {
    event.preventDefault();
    searchListings();
});
filters.addEventListener("reset", () => setTimeout(searchListings, 0));
searchListings();
