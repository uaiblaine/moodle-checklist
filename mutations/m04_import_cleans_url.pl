my $old = <<'OLD';
clean_param($line->linkurl, PARAM_URL)
OLD
chop $old;
my $new = <<'NEW';
$line->linkurl
NEW
chop $new;
s/\Q$old\E/$new/ or die "M04 did not match";
