my $old = <<'OLD';
[description]="CONTENT_OTHERDATA.intro.text"
OLD
chop $old;
my $new = <<'NEW';
description="<% intro %>"
NEW
chop $new;
s/\Q$old\E/$new/ or die "H did not match";
