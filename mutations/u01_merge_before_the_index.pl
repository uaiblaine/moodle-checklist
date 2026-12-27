my $old = <<'OLD';
        while (($fromitem = \mod_checklist\local\duplicate_checks::merge_batch($fromitem)) !== null) {
OLD
chop $old;
my $new = <<'NEW';
        while (false) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "U01 did not match";
