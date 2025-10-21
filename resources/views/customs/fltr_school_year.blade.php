<select id="selectFltrSchoolYear" class="form-control col-md-3">
    <option value="">All School Year</option>
    @foreach ($school_years as $school_year)
        <option value="{{ $school_year->name }}" {{ $school_year->default ? 'selected' : '' }}>
            {{ $school_year->name }}
        </option>
    @endforeach
</select>