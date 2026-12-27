my $old = <<'OLD';
trim(clean_param($line->displaytext, PARAM_TEXT))
OLD
chop $old;
my $new = <<'NEW';
trim($line->displaytext)
NEW
chop $new;
s/\Q$old\E/$new/ or die "M03 did not match";
