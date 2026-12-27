my $old = <<'OLD';
(array_key_exists($courseid, checklist_class::get_linkable_courses()) || $DB->record_exists_sql($sql, $params))
OLD
chop $old;
my $new = <<'NEW';
$DB->record_exists_sql($sql, $params)
NEW
chop $new;
s/\Q$old\E/$new/ or die "B11 did not match";
