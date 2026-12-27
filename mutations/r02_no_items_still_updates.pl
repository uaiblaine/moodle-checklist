my $old = <<'OLD';
    if (!$course = $DB->get_record('course', ['id' => $checklist->course])) {
OLD
chop $old;
my $new = <<'NEW';
    if (!$items) {
        return;
    }
    if (!$course = $DB->get_record('course', ['id' => $checklist->course])) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "R02 did not match";
