my $old = <<'OLD';
$page = max(0, optional_param('page', 0, PARAM_INT));
OLD
chop $old;
my $new = <<'NEW';
$page = optional_param('page', 0, PARAM_INT);
NEW
chop $new;
s/\Q$old\E/$new/ or die "P01 did not match";
