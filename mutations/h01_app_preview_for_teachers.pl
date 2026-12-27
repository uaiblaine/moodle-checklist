my $old = <<'OLD';
has_capability('mod/checklist:updateown', $context) ? $USER->id : 0;
OLD
chop $old;
my $new = <<'NEW';
$USER->id;
NEW
chop $new;
s/\Q$old\E/$new/ or die "H01 did not match";
