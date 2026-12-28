my $old = <<'OLD';
 || $this->checklist->autoupdate == CHECKLIST_AUTOUPDATE_NO) {
OLD
chop $old;
my $new = <<'NEW';
) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "S15 did not match";
