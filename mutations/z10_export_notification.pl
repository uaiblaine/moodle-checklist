my $old = <<'OLD';
if ($notification = $DB->get_record('checklist_comp_notification', $params)) {
OLD
chop $old;
my $new = <<'NEW';
if ($notification = false) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "Z10 did not match";
