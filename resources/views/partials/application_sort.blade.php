{{-- Order of the applicants list. "DSS priority" is advisory: verified IP, oldest, DSS score, then first to apply. --}}
<label class="filter-label" for="filterSort">Order</label>
<select name="sort" id="filterSort" class="form-select bg-light auto-filter">
    <option value="">Deadlines first, then newest</option>
    <option value="priority" @selected(request('sort') === 'priority') title="Verified IP first, then the oldest, then the higher DSS score">DSS priority</option>
</select>
