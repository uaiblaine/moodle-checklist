my $old = <<'OLD';
get_user_capability_course('report/completion:view', null,
OLD
chop $old;
my $new = <<'NEW';
get_user_capability_course('mod/checklist:updateown', null,
NEW
chop $new;
s/\Q$old\E/$new/ or die "G05 did not match";
