<select id="selectFltrGradeLevel" class="form-control col-md-3">
    <option value="">All Grade Levels</option>
    @foreach ($grade_levels as $grade_level_key => $grade_level_val)
        <option value="{{ $grade_level_val }}">{{ $grade_level_val }}</option>
    @endforeach
</select>